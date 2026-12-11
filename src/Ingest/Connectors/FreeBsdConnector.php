<?php

declare(strict_types=1);

namespace App\Ingest\Connectors;

use App\Ingest\AdvisoryUpserter;
use App\Ingest\ConnectorInterface;
use PDO;
use RuntimeException;

final class FreeBsdConnector implements ConnectorInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function sourceKey(): string
    {
        return 'freebsd_rss';
    }

    public function ingest(string $rawBody, int $snapshotId): array
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($rawBody, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if ($xml === false || !isset($xml->channel->item)) {
            throw new RuntimeException('FreeBSD Security Advisories XML feed could not be parsed.');
        }

        $upserter = new AdvisoryUpserter($this->pdo);
        $fetched = 0;
        $upserted = 0;
        $events = 0;

        foreach ($xml->channel->item as $item) {
            if ($fetched >= 100) {
                break;
            }
            $fetched++;
            $title = trim((string) $item->title);
            $link = trim((string) $item->link);
            $pubDate = trim((string) $item->pubDate);
            $desc = trim(strip_tags((string) $item->description));

            preg_match('/(FreeBSD-SA-[A-Za-z0-9:_-]+)/', $title, $m);
            $advId = $m[1] ?? substr(hash('sha256', $title), 0, 16);

            preg_match_all('/CVE-\d{4}-\d{4,}/', $title . ' ' . $desc, $cveMatches);
            $cves = array_values(array_unique($cveMatches[0] ?? []));

            $res = $upserter->upsertAdvisory([
                'advisory_uid' => 'freebsd:' . $advId,
                'source_key' => $this->sourceKey(),
                'vendor_advisory_id' => $advId,
                'product_slug' => 'freebsd',
                'release_slug' => 'freebsd-14-2',
                'system_label' => 'FreeBSD',
                'release_label' => 'FreeBSD 13.x / 14.x',
                'title' => $title,
                'summary' => mb_substr($desc ?: $title, 0, 1200),
                'vendor_severity' => 'high',
                'patch_status' => 'published',
                'mitigation_notes' => 'Run freebsd-update fetch install and reboot if kernel/base libraries were updated.',
                'published_at' => $pubDate ? gmdate('Y-m-d H:i:s', strtotime($pubDate) ?: time()) : gmdate('Y-m-d H:i:s'),
                'canonical_url' => $link ?: 'https://www.freebsd.org/security/advisories/',
                'license_terms' => 'FreeBSD Project Public Advisories',
                'fetch_method' => 'https_xml',
                'snapshot_id' => $snapshotId,
                'country_code' => 'US',
                'cves' => $cves,
                'packages' => [
                    [
                        'package_name' => 'FreeBSD Base System',
                        'release_slug' => 'freebsd-14-2',
                        'fixed_version' => $advId,
                        'availability_status' => 'fixed',
                        'update_command' => 'sudo freebsd-update fetch install',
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
