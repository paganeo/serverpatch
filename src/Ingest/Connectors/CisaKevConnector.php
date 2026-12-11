<?php

declare(strict_types=1);

namespace App\Ingest\Connectors;

use App\Ingest\ConnectorInterface;
use PDO;
use RuntimeException;

final class CisaKevConnector implements ConnectorInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function sourceKey(): string
    {
        return 'cisa_kev';
    }

    public function ingest(string $rawBody, int $snapshotId): array
    {
        $data = json_decode($rawBody, true);
        if (!is_array($data) || !isset($data['vulnerabilities']) || !is_array($data['vulnerabilities'])) {
            throw new RuntimeException('CISA KEV feed returned invalid JSON.');
        }

        $vulns = array_slice($data['vulnerabilities'], -100);
        $fetched = 0;
        $upserted = 0;
        $now = gmdate('Y-m-d H:i:s');

        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'mysql'
            ? 'INSERT INTO cves (cve_id, nvd_url, is_kev, kev_date_added, kev_due_date, kev_ransomware_use, kev_notes, enriched_at, created_at)
               VALUES (:cve, :url, 1, :added, :due, :ransom, :notes, :now, :now2)
               ON DUPLICATE KEY UPDATE is_kev = 1, kev_date_added = VALUES(kev_date_added), kev_due_date = VALUES(kev_due_date), kev_ransomware_use = VALUES(kev_ransomware_use), kev_notes = VALUES(kev_notes), enriched_at = VALUES(enriched_at)'
            : 'INSERT INTO cves (cve_id, nvd_url, is_kev, kev_date_added, kev_due_date, kev_ransomware_use, kev_notes, enriched_at, created_at)
               VALUES (:cve, :url, 1, :added, :due, :ransom, :notes, :now, :now2)
               ON CONFLICT(cve_id) DO UPDATE SET is_kev = 1, kev_date_added = excluded.kev_date_added, kev_due_date = excluded.kev_due_date, kev_ransomware_use = excluded.kev_ransomware_use, kev_notes = excluded.kev_notes, enriched_at = excluded.enriched_at';

        $stmt = $this->pdo->prepare($sql);

        foreach ($vulns as $v) {
            if (!is_array($v) || empty($v['cveID'])) {
                continue;
            }
            $fetched++;
            $cve = (string) $v['cveID'];
            $stmt->execute([
                ':cve' => $cve,
                ':url' => "https://nvd.nist.gov/vuln/detail/{$cve}",
                ':added' => $v['dateAdded'] ?? null,
                ':due' => $v['dueDate'] ?? null,
                ':ransom' => $v['knownRansomwareCampaignUse'] ?? 'Unknown',
                ':notes' => mb_substr((string) ($v['shortDescription'] ?? ''), 0, 800),
                ':now' => $now,
                ':now2' => $now,
            ]);
            $upserted++;
        }

        return ['fetched' => $fetched, 'upserted' => $upserted, 'events' => 0];
    }
}
