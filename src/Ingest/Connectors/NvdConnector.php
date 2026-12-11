<?php

declare(strict_types=1);

namespace App\Ingest\Connectors;

use App\Ingest\ConnectorInterface;
use PDO;
use RuntimeException;

final class NvdConnector implements ConnectorInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function sourceKey(): string
    {
        return 'nvd_cve';
    }

    public function ingest(string $rawBody, int $snapshotId): array
    {
        $data = json_decode($rawBody, true);
        if (!is_array($data) || !isset($data['vulnerabilities']) || !is_array($data['vulnerabilities'])) {
            throw new RuntimeException('NVD CVE 2.0 API returned invalid JSON.');
        }

        $fetched = 0;
        $upserted = 0;
        $now = gmdate('Y-m-d H:i:s');

        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'mysql'
            ? 'INSERT INTO cves (cve_id, cvss_v3_score, cvss_v3_vector, nvd_severity, nvd_description, nvd_url, enriched_at, created_at)
               VALUES (:cve, :score, :vec, :sev, :desc, :url, :now, :now2)
               ON DUPLICATE KEY UPDATE cvss_v3_score = VALUES(cvss_v3_score), cvss_v3_vector = VALUES(cvss_v3_vector), nvd_severity = VALUES(nvd_severity), nvd_description = VALUES(nvd_description), enriched_at = VALUES(enriched_at)'
            : 'INSERT INTO cves (cve_id, cvss_v3_score, cvss_v3_vector, nvd_severity, nvd_description, nvd_url, enriched_at, created_at)
               VALUES (:cve, :score, :vec, :sev, :desc, :url, :now, :now2)
               ON CONFLICT(cve_id) DO UPDATE SET cvss_v3_score = excluded.cvss_v3_score, cvss_v3_vector = excluded.cvss_v3_vector, nvd_severity = excluded.nvd_severity, nvd_description = excluded.nvd_description, enriched_at = excluded.enriched_at';

        $stmt = $this->pdo->prepare($sql);

        foreach ($data['vulnerabilities'] as $item) {
            $cve = $item['cve'] ?? null;
            if (!is_array($cve) || empty($cve['id'])) {
                continue;
            }
            $fetched++;
            $cveId = (string) $cve['id'];

            $score = null;
            $vector = null;
            $severity = null;
            $metrics = $cve['metrics']['cvssMetricV31'][0]['cvssData']
                ?? $cve['metrics']['cvssMetricV30'][0]['cvssData']
                ?? null;
            if (is_array($metrics)) {
                $score = isset($metrics['baseScore']) ? (float) $metrics['baseScore'] : null;
                $vector = isset($metrics['vectorString']) ? (string) $metrics['vectorString'] : null;
                $severity = isset($metrics['baseSeverity']) ? strtolower((string) $metrics['baseSeverity']) : null;
            }

            $desc = '';
            foreach (($cve['descriptions'] ?? []) as $d) {
                if (($d['lang'] ?? '') === 'en') {
                    $desc = (string) ($d['value'] ?? '');
                    break;
                }
            }

            $stmt->execute([
                ':cve' => $cveId,
                ':score' => $score,
                ':vec' => $vector,
                ':sev' => $severity,
                ':desc' => mb_substr($desc, 0, 1000),
                ':url' => "https://nvd.nist.gov/vuln/detail/{$cveId}",
                ':now' => $now,
                ':now2' => $now,
            ]);
            $upserted++;

            if ($severity !== null) {
                $this->flagDiscrepancies($cveId, $severity);
            }
        }

        return ['fetched' => $fetched, 'upserted' => $upserted, 'events' => 0];
    }

    private function flagDiscrepancies(string $cveId, string $nvdSeverity): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT ac.advisory_id, ac.cve_id, ac.vendor_severity_claim
             FROM advisory_cves ac
             JOIN cves c ON c.id = ac.cve_id
             WHERE c.cve_id = :cve'
        );
        $stmt->execute([':cve' => $cveId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as $row) {
            $vendorSev = strtolower((string) ($row['vendor_severity_claim'] ?? ''));
            if ($vendorSev !== '' && $vendorSev !== $nvdSeverity) {
                $detail = "Vendor rated '{$vendorSev}' while NVD CVSS v3 rated '{$nvdSeverity}'. Vendor advisory takes precedence for package fix applicability.";
                $upd = $this->pdo->prepare(
                    'UPDATE advisory_cves SET nvd_severity_claim = :nvd, has_discrepancy = 1, discrepancy_detail = :detail WHERE advisory_id = :adv AND cve_id = :cid'
                );
                $upd->execute([
                    ':nvd' => $nvdSeverity,
                    ':detail' => $detail,
                    ':adv' => $row['advisory_id'],
                    ':cid' => $row['cve_id'],
                ]);
            }
        }
    }
}
