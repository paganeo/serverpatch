<?php

declare(strict_types=1);

namespace App\Ingest\Connectors;

use App\Ingest\AdvisoryUpserter;
use App\Ingest\ConnectorInterface;
use PDO;
use RuntimeException;

final class RedHatConnector implements ConnectorInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function sourceKey(): string
    {
        return 'redhat_csaf';
    }

    public function ingest(string $rawBody, int $snapshotId): array
    {
        $items = json_decode($rawBody, true);
        if (!is_array($items) || empty($items)) {
            throw new RuntimeException('Red Hat Security Data API returned invalid or empty JSON.');
        }

        $upserter = new AdvisoryUpserter($this->pdo);
        $fetched = 0;
        $upserted = 0;
        $events = 0;

        foreach (array_slice($items, 0, 80) as $entry) {
            if (!is_array($entry) || empty($entry['CVE'])) {
                continue;
            }
            $fetched++;
            $cve = (string) $entry['CVE'];
            $severity = strtolower((string) ($entry['severity'] ?? 'medium'));
            $advisories = is_array($entry['advisories'] ?? null) ? $entry['advisories'] : [];
            $advId = !empty($advisories) ? (string) $advisories[0] : $cve;
            $hasFix = !empty($advisories);

            $packages = [];
            foreach (array_slice((array) ($entry['affected_packages'] ?? []), 0, 8) as $pkgStr) {
                if (!is_string($pkgStr) || $pkgStr === '') {
                    continue;
                }
                $packages[] = [
                    'package_name' => $pkgStr,
                    'release_slug' => 'rhel-9',
                    'fixed_version' => $hasFix ? 'Fixed via ' . $advId : null,
                    'availability_status' => $hasFix ? 'fixed' : 'not_fixed',
                    'update_command' => 'sudo dnf update --security',
                    'reboot_required' => str_starts_with($pkgStr, 'kernel'),
                ];
            }

            $pubDate = !empty($entry['public_date'])
                ? gmdate('Y-m-d H:i:s', strtotime((string) $entry['public_date']) ?: time())
                : gmdate('Y-m-d H:i:s');

            $url = $hasFix
                ? "https://access.redhat.com/errata/{$advId}"
                : "https://access.redhat.com/security/cve/{$cve}";

            $res = $upserter->upsertAdvisory([
                'advisory_uid' => 'redhat:' . $advId . ':' . $cve,
                'source_key' => $this->sourceKey(),
                'vendor_advisory_id' => $advId,
                'product_slug' => 'rhel',
                'release_slug' => 'rhel-9',
                'system_label' => 'Red Hat Enterprise Linux',
                'release_label' => 'RHEL 8 / 9',
                'title' => "{$advId} ({$cve}) — Red Hat Security Advisory",
                'summary' => mb_substr((string) ($entry['bugzilla_description'] ?? "Red Hat security entry for {$cve}."), 0, 1200),
                'vendor_severity' => $severity,
                'patch_status' => $hasFix ? 'published' : 'unpatched',
                'mitigation_notes' => $hasFix ? "Apply errata {$advId} via dnf update --security." : 'No Red Hat errata published yet; monitor vendor CVE page.',
                'published_at' => $pubDate,
                'canonical_url' => $url,
                'license_terms' => 'Red Hat Security Data API',
                'fetch_method' => 'https_json',
                'snapshot_id' => $snapshotId,
                'country_code' => 'US',
                'cves' => [$cve],
                'packages' => $packages,
            ]);

            if ($res['upserted']) {
                $upserted++;
            }
            if ($res['event_emitted']) {
                $events++;
            }
        }

        return ['fetched' => $fetched, 'upserted' => $upserted, 'events' => $events];
    }
}
