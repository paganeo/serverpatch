<?php

declare(strict_types=1);

namespace App\Ingest\Connectors;

use App\Ingest\AdvisoryUpserter;
use App\Ingest\ConnectorInterface;
use PDO;
use RuntimeException;

final class UbuntuUsnConnector implements ConnectorInterface
{
    private const RELEASE_MAP = [
        'noble' => ['slug' => 'ubuntu-24-04', 'label' => '24.04 LTS (Noble)'],
        'jammy' => ['slug' => 'ubuntu-22-04', 'label' => '22.04 LTS (Jammy)'],
        'focal' => ['slug' => 'ubuntu-20-04', 'label' => '20.04 LTS (Focal)'],
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function sourceKey(): string
    {
        return 'ubuntu_usn';
    }

    public function ingest(string $rawBody, int $snapshotId): array
    {
        $data = json_decode($rawBody, true);
        if (!is_array($data)) {
            throw new RuntimeException('Ubuntu USN feed returned invalid JSON.');
        }

        // notices.json can be keyed by USN ID or have a 'notices' array
        $notices = $data['notices'] ?? $data;
        if (!is_array($notices) || empty($notices)) {
            throw new RuntimeException('Ubuntu USN feed returned empty notices list.');
        }

        $upserter = new AdvisoryUpserter($this->pdo);
        $fetched = 0;
        $upserted = 0;
        $events = 0;

        $slice = array_slice($notices, 0, 100, true);
        foreach ($slice as $key => $notice) {
            if (!is_array($notice)) {
                continue;
            }
            $fetched++;
            $usnId = (string) ($notice['id'] ?? $key);
            if (!str_starts_with(strtoupper($usnId), 'USN-')) {
                $usnId = 'USN-' . $usnId;
            }

            $cves = [];
            foreach (($notice['cves'] ?? []) as $c) {
                if (is_string($c)) {
                    $cves[] = $c;
                } elseif (is_array($c) && isset($c['id'])) {
                    $cves[] = (string) $c['id'];
                }
            }

            $packages = [];
            $releaseSlug = null;
            $releaseLabels = [];
            $releasePackages = $notice['release_packages'] ?? [];
            if (is_array($releasePackages)) {
                foreach ($releasePackages as $codename => $pkgs) {
                    $mapped = self::RELEASE_MAP[(string) $codename] ?? null;
                    if ($mapped) {
                        $releaseSlug ??= $mapped['slug'];
                        $releaseLabels[] = $mapped['label'];
                    }
                    if (!is_array($pkgs)) {
                        continue;
                    }
                    foreach (array_slice($pkgs, 0, 10) as $pkgName => $pkgInfo) {
                        $name = is_array($pkgInfo) ? (string) ($pkgInfo['name'] ?? $pkgName) : (string) $pkgName;
                        $ver = is_array($pkgInfo) ? (string) ($pkgInfo['version'] ?? '') : '';
                        if ($name === '') {
                            continue;
                        }
                        $packages[] = [
                            'package_name' => $name,
                            'release_slug' => $mapped['slug'] ?? null,
                            'fixed_version' => $ver !== '' ? $ver : null,
                            'availability_status' => $ver !== '' ? 'fixed' : 'unknown',
                            'update_command' => "sudo apt-get update && sudo apt-get install --only-upgrade {$name}",
                            'reboot_required' => str_contains($name, 'linux-image'),
                        ];
                    }
                }
            }

            $ts = $notice['timestamp'] ?? $notice['published'] ?? null;
            $publishedAt = is_numeric($ts)
                ? gmdate('Y-m-d H:i:s', (int) $ts)
                : (is_string($ts) ? gmdate('Y-m-d H:i:s', strtotime($ts) ?: time()) : gmdate('Y-m-d H:i:s'));

            $res = $upserter->upsertAdvisory([
                'advisory_uid' => 'ubuntu:' . $usnId,
                'source_key' => $this->sourceKey(),
                'vendor_advisory_id' => $usnId,
                'product_slug' => 'ubuntu-server',
                'release_slug' => $releaseSlug,
                'system_label' => 'Ubuntu Server',
                'release_label' => implode(', ', array_unique($releaseLabels)) ?: 'Ubuntu LTS',
                'title' => (string) ($notice['title'] ?? "{$usnId}: Ubuntu Security Notice"),
                'summary' => mb_substr(strip_tags((string) ($notice['description'] ?? $notice['summary'] ?? 'Official Ubuntu Security Notice.')), 0, 1200),
                'vendor_severity' => strtolower((string) ($notice['priority'] ?? 'medium')),
                'patch_status' => empty($packages) ? 'unpatched' : 'published',
                'mitigation_notes' => (string) ($notice['instructions'] ?? 'Run apt-get update and upgrade affected packages from official Ubuntu repositories.'),
                'published_at' => $publishedAt,
                'canonical_url' => 'https://ubuntu.com/security/notices/' . rawurlencode($usnId),
                'license_terms' => 'Canonical / Ubuntu Security Notices',
                'fetch_method' => 'https_json',
                'snapshot_id' => $snapshotId,
                'country_code' => 'GB',
                'cves' => $cves,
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
