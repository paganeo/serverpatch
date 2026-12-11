<?php

declare(strict_types=1);

namespace App\Ingest;

use PDO;

final class AdvisoryUpserter
{
    private PublicEventLog $eventLog;

    public function __construct(private readonly PDO $pdo)
    {
        $this->eventLog = new PublicEventLog($pdo);
    }

    public function upsertAdvisory(array $item): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $uid = $item['advisory_uid'];

        $productId = $this->resolveProductId($item['product_slug'] ?? null);
        $releaseId = $this->resolveReleaseId($item['release_slug'] ?? null);

        $hashPayload = [
            'title' => $item['title'],
            'summary' => $item['summary'],
            'vendor_severity' => $item['vendor_severity'],
            'patch_status' => $item['patch_status'],
            'kb_article' => $item['kb_article'] ?? null,
            'canonical_url' => $item['canonical_url'],
            'cves' => $item['cves'] ?? [],
            'packages' => $item['packages'] ?? [],
        ];
        $contentHash = hash('sha256', (string) json_encode($hashPayload, JSON_UNESCAPED_SLASHES));

        $existing = $this->pdo->prepare('SELECT id, content_hash FROM advisories WHERE advisory_uid = :uid');
        $existing->execute([':uid' => $uid]);
        $row = $existing->fetch();

        $upserted = false;
        if ($row) {
            $advisoryId = (int) $row['id'];
            if ($row['content_hash'] !== $contentHash) {
                $upd = $this->pdo->prepare(
                    'UPDATE advisories SET
                        product_id = :product_id, release_id = :release_id, title = :title, summary = :summary,
                        vendor_severity = :severity, patch_status = :patch_status, mitigation_notes = :mitigation,
                        kb_article = :kb, published_at = :published_at, updated_at = :updated_at,
                        synced_at = :synced_at, canonical_url = :url, upstream_checksum = :checksum,
                        license_terms = :license, fetch_method = :method, raw_snapshot_id = :snapshot_id,
                        content_hash = :hash, discrepancy_note = :discrepancy
                     WHERE id = :id'
                );
                $upd->execute([
                    ':product_id' => $productId,
                    ':release_id' => $releaseId,
                    ':title' => $item['title'],
                    ':summary' => $item['summary'],
                    ':severity' => $item['vendor_severity'],
                    ':patch_status' => $item['patch_status'],
                    ':mitigation' => $item['mitigation_notes'] ?? null,
                    ':kb' => $item['kb_article'] ?? null,
                    ':published_at' => $item['published_at'] ?? null,
                    ':updated_at' => $item['updated_at'] ?? null,
                    ':synced_at' => $now,
                    ':url' => $item['canonical_url'],
                    ':checksum' => $item['upstream_checksum'] ?? null,
                    ':license' => $item['license_terms'] ?? null,
                    ':method' => $item['fetch_method'] ?? 'https_json',
                    ':snapshot_id' => $item['snapshot_id'] ?? null,
                    ':hash' => $contentHash,
                    ':discrepancy' => $item['discrepancy_note'] ?? null,
                    ':id' => $advisoryId,
                ]);
                $upserted = true;
            }
        } else {
            $ins = $this->pdo->prepare(
                'INSERT INTO advisories (
                    advisory_uid, source_key, vendor_advisory_id, product_id, release_id,
                    title, summary, vendor_severity, patch_status, mitigation_notes, kb_article,
                    published_at, updated_at, withdrawn_at, synced_at, canonical_url,
                    upstream_checksum, license_terms, fetch_method, raw_snapshot_id,
                    content_hash, discrepancy_note, created_at
                ) VALUES (
                    :uid, :source_key, :vendor_id, :product_id, :release_id,
                    :title, :summary, :severity, :patch_status, :mitigation, :kb,
                    :published_at, :updated_at, NULL, :synced_at, :url,
                    :checksum, :license, :method, :snapshot_id,
                    :hash, :discrepancy, :created_at
                )'
            );
            $ins->execute([
                ':uid' => $uid,
                ':source_key' => $item['source_key'],
                ':vendor_id' => $item['vendor_advisory_id'],
                ':product_id' => $productId,
                ':release_id' => $releaseId,
                ':title' => $item['title'],
                ':summary' => $item['summary'],
                ':severity' => $item['vendor_severity'],
                ':patch_status' => $item['patch_status'],
                ':mitigation' => $item['mitigation_notes'] ?? null,
                ':kb' => $item['kb_article'] ?? null,
                ':published_at' => $item['published_at'] ?? null,
                ':updated_at' => $item['updated_at'] ?? null,
                ':synced_at' => $now,
                ':url' => $item['canonical_url'],
                ':checksum' => $item['upstream_checksum'] ?? null,
                ':license' => $item['license_terms'] ?? null,
                ':method' => $item['fetch_method'] ?? 'https_json',
                ':snapshot_id' => $item['snapshot_id'] ?? null,
                ':hash' => $contentHash,
                ':discrepancy' => $item['discrepancy_note'] ?? null,
                ':created_at' => $now,
            ]);
            $advisoryId = (int) $this->pdo->lastInsertId();
            $upserted = true;
        }

        $cveList = [];
        foreach (($item['cves'] ?? []) as $cveId) {
            if (!preg_match('/^CVE-\d{4}-\d{4,}$/', $cveId)) {
                continue;
            }
            $cveList[] = $cveId;
            $cveDbId = $this->ensureCve($cveId, $item['country_code'] ?? null);
            $this->linkAdvisoryCve($advisoryId, $cveDbId, $item['vendor_severity']);
        }

        $fixedSummary = [];
        foreach (($item['packages'] ?? []) as $pkg) {
            if (!empty($pkg['fixed_version'])) {
                $fixedSummary[] = $pkg['package_name'] . ' ' . $pkg['fixed_version'];
            }
        }
        if ($upserted && !empty($item['packages'])) {
            $delPkg = $this->pdo->prepare('DELETE FROM fixed_packages WHERE advisory_id = :adv');
            $delPkg->execute([':adv' => $advisoryId]);

            $insPkg = $this->pdo->prepare(
                'INSERT INTO fixed_packages (advisory_id, release_id, package_name, architecture, affected_version, fixed_version, availability_status, update_command, reboot_required, source_url)
                 VALUES (:adv, :rel, :pkg, :arch, :aff, :fix, :status, :cmd, :reboot, :url)'
            );
            foreach ($item['packages'] as $pkg) {
                $pkgRelId = isset($pkg['release_slug']) ? $this->resolveReleaseId($pkg['release_slug']) : $releaseId;
                $insPkg->execute([
                    ':adv' => $advisoryId,
                    ':rel' => $pkgRelId,
                    ':pkg' => $pkg['package_name'],
                    ':arch' => $pkg['architecture'] ?? 'all',
                    ':aff' => $pkg['affected_version'] ?? null,
                    ':fix' => $pkg['fixed_version'] ?? null,
                    ':status' => $pkg['availability_status'] ?? 'fixed',
                    ':cmd' => $pkg['update_command'] ?? null,
                    ':reboot' => !empty($pkg['reboot_required']) ? 1 : 0,
                    ':url' => $pkg['source_url'] ?? $item['canonical_url'],
                ]);
            }
        }

        $eventEmitted = $this->eventLog->emitAdvisoryEvent([
            'advisory_id' => $advisoryId,
            'source_key' => $item['source_key'],
            'vendor_advisory_id' => $item['vendor_advisory_id'],
            'system_label' => $item['system_label'] ?? 'Server OS',
            'release_label' => $item['release_label'] ?? null,
            'cve_list' => implode(', ', array_unique($cveList)),
            'fixed_versions_summary' => implode('; ', array_slice($fixedSummary, 0, 5)),
            'vendor_severity' => $item['vendor_severity'],
            'vendor_published_at' => $item['published_at'] ?? null,
            'fetch_method' => $item['fetch_method'] ?? 'https_json',
            'source_url' => $item['canonical_url'],
        ]);

        return ['upserted' => $upserted, 'event_emitted' => $eventEmitted, 'advisory_id' => $advisoryId];
    }

    public function ensureCve(string $cveId, ?string $countryCode = null): int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM cves WHERE cve_id = :cve');
        $stmt->execute([':cve' => $cveId]);
        $row = $stmt->fetch();
        if ($row) {
            return (int) $row['id'];
        }
        $ins = $this->pdo->prepare(
            'INSERT INTO cves (cve_id, nvd_url, country_code, created_at) VALUES (:cve, :url, :cc, :now)'
        );
        $ins->execute([
            ':cve' => $cveId,
            ':url' => "https://nvd.nist.gov/vuln/detail/{$cveId}",
            ':cc' => $countryCode,
            ':now' => gmdate('Y-m-d H:i:s'),
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    private function linkAdvisoryCve(int $advisoryId, int $cveDbId, string $vendorSeverity): void
    {
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'mysql'
            ? 'INSERT IGNORE INTO advisory_cves (advisory_id, cve_id, vendor_severity_claim) VALUES (:adv, :cve, :sev)'
            : 'INSERT OR IGNORE INTO advisory_cves (advisory_id, cve_id, vendor_severity_claim) VALUES (:adv, :cve, :sev)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':adv' => $advisoryId, ':cve' => $cveDbId, ':sev' => $vendorSeverity]);
    }

    private function resolveProductId(?string $slug): ?int
    {
        if (!$slug) {
            return null;
        }
        $stmt = $this->pdo->prepare('SELECT id FROM products WHERE slug = :slug');
        $stmt->execute([':slug' => $slug]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : null;
    }

    private function resolveReleaseId(?string $slug): ?int
    {
        if (!$slug) {
            return null;
        }
        $stmt = $this->pdo->prepare('SELECT id FROM releases WHERE slug = :slug');
        $stmt->execute([':slug' => $slug]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : null;
    }
}
