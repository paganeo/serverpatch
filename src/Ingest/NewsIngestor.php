<?php

declare(strict_types=1);

namespace App\Ingest;

use PDO;
use Throwable;

final class NewsIngestor
{
    private const FEEDS = [
        [
            'name' => 'Ubuntu Security Notices',
            'host' => 'ubuntu.com',
            'url' => 'https://ubuntu.com/security/notices/rss.xml',
        ],
        [
            'name' => 'Debian Security Announcements',
            'host' => 'www.debian.org',
            'url' => 'https://www.debian.org/security/dsa',
        ],
        [
            'name' => 'FreeBSD Security Advisories',
            'host' => 'www.freebsd.org',
            'url' => 'https://www.freebsd.org/security/feed.xml',
        ],
    ];

    private SafeHttpClient $http;

    public function __construct(private readonly PDO $pdo, ?SafeHttpClient $http = null)
    {
        $this->http = $http ?? new SafeHttpClient();
    }

    public function runAll(): array
    {
        $results = [];
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'mysql'
            ? 'INSERT IGNORE INTO news_items (news_uid, source_name, source_host, title, summary, canonical_url, published_at, synced_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            : 'INSERT OR IGNORE INTO news_items (news_uid, source_name, source_host, title, summary, canonical_url, published_at, synced_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
        $stmt = $this->pdo->prepare($sql);
        $now = gmdate('Y-m-d H:i:s');

        foreach (self::FEEDS as $feed) {
            try {
                $resp = $this->http->fetch($feed['url'], $feed['host']);
                if ($resp['status'] < 200 || $resp['status'] >= 300 || trim($resp['body']) === '') {
                    $results[$feed['name']] = ['status' => 'failed', 'http_status' => $resp['status']];
                    continue;
                }
                $items = $this->parseFeed($resp['body']);
                $inserted = 0;
                foreach (array_slice($items, 0, 20) as $item) {
                    $uid = hash('sha256', $feed['host'] . '|' . $item['link']);
                    $stmt->execute([
                        $uid,
                        $feed['name'],
                        $feed['host'],
                        mb_substr($item['title'], 0, 500),
                        mb_substr($item['summary'], 0, 800),
                        $item['link'],
                        $item['published_at'],
                        $now,
                    ]);
                    if ($stmt->rowCount() > 0) {
                        $inserted++;
                    }
                }
                $results[$feed['name']] = ['status' => 'success', 'fetched' => count($items), 'inserted' => $inserted];
            } catch (Throwable $e) {
                $results[$feed['name']] = ['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 200)];
            }
        }

        return $results;
    }

    private function parseFeed(string $xmlBody): array
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlBody, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if ($xml === false) {
            return [];
        }

        $items = [];
        // RSS 2.0
        if (isset($xml->channel->item)) {
            foreach ($xml->channel->item as $it) {
                $items[] = $this->normalizeItem(
                    (string) $it->title,
                    (string) $it->link,
                    (string) $it->description,
                    (string) $it->pubDate
                );
            }
        }
        // RDF / RSS 1.0 (e.g. Debian DSA)
        elseif (isset($xml->item)) {
            foreach ($xml->item as $it) {
                $dc = $it->children('http://purl.org/dc/elements/1.1/');
                $items[] = $this->normalizeItem(
                    (string) $it->title,
                    (string) $it->link,
                    (string) $it->description,
                    (string) ($dc->date ?? '')
                );
            }
        }
        // Atom
        elseif (isset($xml->entry)) {
            foreach ($xml->entry as $it) {
                $link = (string) ($it->link['href'] ?? $it->link);
                $items[] = $this->normalizeItem(
                    (string) $it->title,
                    $link,
                    (string) ($it->summary ?? $it->content),
                    (string) ($it->updated ?? $it->published)
                );
            }
        }

        return array_values(array_filter($items, static fn(array $i): bool => $i['title'] !== '' && $i['link'] !== ''));
    }

    private function normalizeItem(string $title, string $link, string $desc, string $dateStr): array
    {
        $ts = $dateStr !== '' ? strtotime($dateStr) : false;
        return [
            'title' => trim(html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            'link' => trim($link),
            'summary' => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($desc), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? ''),
            'published_at' => gmdate('Y-m-d H:i:s', $ts !== false ? $ts : time()),
        ];
    }
}
