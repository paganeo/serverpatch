<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use PDO;

final class SitemapService
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function generate(): string
    {
        $base = Config::appUrl();
        $urls = [
            ['loc' => $base . '/', 'lastmod' => gmdate('Y-m-d')],
            ['loc' => $base . '/systems', 'lastmod' => gmdate('Y-m-d')],
            ['loc' => $base . '/advisories', 'lastmod' => gmdate('Y-m-d')],
            ['loc' => $base . '/year/2026', 'lastmod' => gmdate('Y-m-d')],
            ['loc' => $base . '/year/2025', 'lastmod' => gmdate('Y-m-d')],
            ['loc' => $base . '/events', 'lastmod' => gmdate('Y-m-d')],
            ['loc' => $base . '/news', 'lastmod' => gmdate('Y-m-d')],
            ['loc' => $base . '/sources', 'lastmod' => gmdate('Y-m-d')],
            ['loc' => $base . '/methodology', 'lastmod' => gmdate('Y-m-d')],
            ['loc' => $base . '/changelog', 'lastmod' => gmdate('Y-m-d')],
            ['loc' => $base . '/privacy', 'lastmod' => gmdate('Y-m-d')],
            ['loc' => $base . '/terms', 'lastmod' => gmdate('Y-m-d')],
            ['loc' => $base . '/contact', 'lastmod' => gmdate('Y-m-d')],
        ];

        $rels = $this->pdo->query('SELECT slug, last_verified_at FROM releases ORDER BY id ASC')->fetchAll();
        foreach ($rels as $r) {
            $urls[] = [
                'loc' => $base . '/releases/' . rawurlencode($r['slug']),
                'lastmod' => $r['last_verified_at'] ? substr((string) $r['last_verified_at'], 0, 10) : gmdate('Y-m-d'),
            ];
        }

        $advs = $this->pdo->query(
            'SELECT a.advisory_uid, a.vendor_advisory_id, a.synced_at, p.slug AS product_slug
             FROM advisories a LEFT JOIN products p ON p.id = a.product_id
             ORDER BY a.id DESC LIMIT 45000'
        )->fetchAll();
        foreach ($advs as $a) {
            $path = (!empty($a['product_slug']) && !empty($a['vendor_advisory_id']))
                ? '/' . rawurlencode((string) $a['product_slug']) . '/notices/' . rawurlencode((string) $a['vendor_advisory_id'])
                : '/advisories/' . rawurlencode((string) $a['advisory_uid']);
            $urls[] = [
                'loc' => $base . $path,
                'lastmod' => substr((string) $a['synced_at'], 0, 10),
            ];
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            $loc = htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8');
            $mod = htmlspecialchars($u['lastmod'], ENT_XML1, 'UTF-8');
            $xml .= "  <url>\n    <loc>{$loc}</loc>\n    <lastmod>{$mod}</lastmod>\n  </url>\n";
        }
        $xml .= "</urlset>\n";
        return $xml;
    }
}
