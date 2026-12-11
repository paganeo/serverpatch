<?php

declare(strict_types=1);

namespace App\Ingest\Connectors;

use App\Ingest\AdvisoryUpserter;
use App\Ingest\ConnectorInterface;
use PDO;
use RuntimeException;

final class MsrcConnector implements ConnectorInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function sourceKey(): string
    {
        return 'msrc_cvrf';
    }

    public function ingest(string $rawBody, int $snapshotId): array
    {
        $data = json_decode($rawBody, true);
        if (!is_array($data) || !isset($data['value']) || !is_array($data['value'])) {
            throw new RuntimeException('MSRC API returned invalid JSON structure.');
        }

        // Include all 2025 and 2026 monthly releases
        $filtered = array_filter($data['value'], static function ($upd): bool {
            if (!is_array($upd) || empty($upd['ID'])) {
                return false;
            }
            $date = (string) ($upd['InitialReleaseDate'] ?? '');
            return str_starts_with($date, '2025-') || str_starts_with($date, '2026-');
        });
        $updates = array_reverse($filtered);
        $upserter = new AdvisoryUpserter($this->pdo);
        $fetched = 0;
        $upserted = 0;
        $events = 0;

        foreach ($updates as $upd) {
            if (!is_array($upd) || empty($upd['ID'])) {
                continue;
            }
            $fetched++;
            $id = (string) $upd['ID'];
            $title = (string) ($upd['DocumentTitle'] ?? "Microsoft Security Updates ({$id})");
            $pub = !empty($upd['InitialReleaseDate'])
                ? gmdate('Y-m-d H:i:s', strtotime((string) $upd['InitialReleaseDate']) ?: time())
                : gmdate('Y-m-d H:i:s');
            $cvrfUrl = (string) ($upd['CvrfUrl'] ?? "https://msrc.microsoft.com/update-guide/releaseNote/{$id}");

            $res = $upserter->upsertAdvisory([
                'advisory_uid' => 'msrc:' . $id,
                'source_key' => $this->sourceKey(),
                'vendor_advisory_id' => 'MSRC-' . $id,
                'product_slug' => 'windows-server',
                'release_slug' => 'windows-server-2022',
                'system_label' => 'Microsoft Windows Server',
                'release_label' => 'Windows Server 2019 / 2022 / 2025',
                'title' => $title,
                'summary' => "Official Microsoft Security Response Center monthly release ({$id}). Review individual KB articles in the MSRC Update Guide.",
                'vendor_severity' => strtolower((string) ($upd['Severity'] ?? 'important')),
                'patch_status' => 'published',
                'mitigation_notes' => 'Install the latest cumulative update via Windows Update, WSUS, or Microsoft Update Catalog.',
                'published_at' => $pub,
                'canonical_url' => $cvrfUrl,
                'license_terms' => 'Microsoft MSRC Public API',
                'fetch_method' => 'https_json',
                'snapshot_id' => $snapshotId,
                'country_code' => 'US',
                'cves' => [],
                'packages' => [
                    [
                        'package_name' => 'Windows Server Cumulative Update',
                        'release_slug' => 'windows-server-2022',
                        'fixed_version' => $id,
                        'availability_status' => 'fixed',
                        'update_command' => 'Install-WindowsUpdate -AcceptAll -IgnoreReboot',
                        'reboot_required' => true,
                    ],
                ],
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
