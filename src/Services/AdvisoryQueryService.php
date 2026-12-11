<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class AdvisoryQueryService
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function getOverviewStats(): array
    {
        $advisories = (int) $this->pdo->query('SELECT COUNT(*) FROM advisories')->fetchColumn();
        $cves = (int) $this->pdo->query('SELECT COUNT(*) FROM cves')->fetchColumn();
        $kevs = (int) $this->pdo->query('SELECT COUNT(*) FROM cves WHERE is_kev = 1')->fetchColumn();
        $unpatched = (int) $this->pdo->query("SELECT COUNT(*) FROM advisories WHERE patch_status = 'unpatched'")->fetchColumn();
        $products = (int) $this->pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
        $releases = (int) $this->pdo->query('SELECT COUNT(*) FROM releases')->fetchColumn();
        $events = (int) $this->pdo->query('SELECT COUNT(*) FROM public_events')->fetchColumn();
        $lastSync = $this->pdo->query('SELECT MAX(last_success_at) FROM source_catalog')->fetchColumn();

        return [
            'advisories' => $advisories,
            'cves' => $cves,
            'kevs' => $kevs,
            'unpatched_critical' => $unpatched,
            'products' => $products,
            'releases' => $releases,
            'public_events' => $events,
            'last_sync_utc' => $lastSync ?: null,
        ];
    }

    public function getCriticalUnpatchedTable(int $limit = 25): array
    {
        $sql = "
            SELECT
                a.id, a.advisory_uid, a.vendor_advisory_id, a.title, a.vendor_severity,
                a.patch_status, a.published_at, a.canonical_url, a.mitigation_notes,
                p.official_name AS product_name, p.slug AS product_slug, p.update_command_template,
                r.version AS release_version,
                GROUP_CONCAT(DISTINCT c.cve_id) AS cves,
                MAX(c.is_kev) AS has_kev,
                MAX(c.cvss_v3_score) AS max_cvss
            FROM advisories a
            LEFT JOIN products p ON p.id = a.product_id
            LEFT JOIN releases r ON r.id = a.release_id
            LEFT JOIN advisory_cves ac ON ac.advisory_id = a.id
            LEFT JOIN cves c ON c.id = ac.cve_id
            WHERE a.patch_status IN ('unpatched', 'disputed')
               OR (a.vendor_severity IN ('critical', 'high') AND EXISTS (
                   SELECT 1 FROM advisory_cves ac2 JOIN cves c2 ON c2.id = ac2.cve_id
                   WHERE ac2.advisory_id = a.id AND c2.is_kev = 1
               ))
            GROUP BY a.id
            ORDER BY has_kev DESC, max_cvss DESC, a.published_at DESC
            LIMIT :lim
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getWorldMapStats(): array
    {
        $sql = "
            SELECT
                COALESCE(v.country_code, 'US') AS country_code,
                COALESCE(v.region, 'Global') AS region,
                COUNT(DISTINCT a.id) AS total_advisories,
                SUM(CASE WHEN a.patch_status = 'unpatched' THEN 1 ELSE 0 END) AS unpatched_count,
                SUM(CASE WHEN a.vendor_severity IN ('critical', 'high') THEN 1 ELSE 0 END) AS high_critical_count,
                COUNT(DISTINCT CASE WHEN c.is_kev = 1 THEN c.id END) AS kev_count,
                GROUP_CONCAT(DISTINCT v.name) AS vendors
            FROM vendors v
            LEFT JOIN products p ON p.vendor_id = v.id
            LEFT JOIN advisories a ON a.product_id = p.id
            LEFT JOIN advisory_cves ac ON ac.advisory_id = a.id
            LEFT JOIN cves c ON c.id = ac.cve_id
            GROUP BY v.country_code, v.region
            ORDER BY total_advisories DESC
        ";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function searchAdvisories(array $filters, int $limit = 30, int $offset = 0): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $q = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(a.title LIKE :q1 OR a.vendor_advisory_id LIKE :q2 OR a.kb_article LIKE :q3 OR EXISTS (
                SELECT 1 FROM advisory_cves acq JOIN cves cq ON cq.id = acq.cve_id WHERE acq.advisory_id = a.id AND cq.cve_id LIKE :q4
            ) OR EXISTS (
                SELECT 1 FROM fixed_packages fpq WHERE fpq.advisory_id = a.id AND fpq.package_name LIKE :q5
            ))';
            $params[':q1'] = $q;
            $params[':q2'] = $q;
            $params[':q3'] = $q;
            $params[':q4'] = $q;
            $params[':q5'] = $q;
        }
        if (!empty($filters['product'])) {
            $where[] = 'p.slug = :product';
            $params[':product'] = $filters['product'];
        }
        if (!empty($filters['severity'])) {
            $where[] = 'a.vendor_severity = :severity';
            $params[':severity'] = strtolower((string) $filters['severity']);
        }
        if (!empty($filters['status'])) {
            $where[] = 'a.patch_status = :status';
            $params[':status'] = strtolower((string) $filters['status']);
        }

        $sql = '
            SELECT a.*, p.official_name AS product_name, p.slug AS product_slug, r.version AS release_version,
                   GROUP_CONCAT(DISTINCT c.cve_id) AS cves,
                   MAX(c.is_kev) AS has_kev
            FROM advisories a
            LEFT JOIN products p ON p.id = a.product_id
            LEFT JOIN releases r ON r.id = a.release_id
            LEFT JOIN advisory_cves ac ON ac.advisory_id = a.id
            LEFT JOIN cves c ON c.id = ac.cve_id
            WHERE ' . implode(' AND ', $where) . '
            GROUP BY a.id
            ORDER BY a.published_at DESC, a.id DESC
            LIMIT :lim OFFSET :off
        ';
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAdvisoryByProductAndVendorId(string $productSlug, string $vendorAdvId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.advisory_uid FROM advisories a
             JOIN products p ON p.id = a.product_id
             WHERE p.slug = :pslug AND a.vendor_advisory_id = :vid
             LIMIT 1'
        );
        $stmt->execute([':pslug' => $productSlug, ':vid' => $vendorAdvId]);
        $uid = $stmt->fetchColumn();
        if ($uid === false) {
            return null;
        }
        return $this->getAdvisoryDetail((string) $uid);
    }

    public function getAdvisoryDetail(string $uidOrId): ?array
    {
        if (ctype_digit($uidOrId)) {
            $stmt = $this->pdo->prepare('SELECT a.*, p.official_name AS product_name, p.slug AS product_slug, p.package_manager, p.update_command_template, r.version AS release_version, r.slug AS release_slug FROM advisories a LEFT JOIN products p ON p.id = a.product_id LEFT JOIN releases r ON r.id = a.release_id WHERE a.id = :id');
            $stmt->execute([':id' => (int) $uidOrId]);
        } else {
            $stmt = $this->pdo->prepare('SELECT a.*, p.official_name AS product_name, p.slug AS product_slug, p.package_manager, p.update_command_template, r.version AS release_version, r.slug AS release_slug FROM advisories a LEFT JOIN products p ON p.id = a.product_id LEFT JOIN releases r ON r.id = a.release_id WHERE a.advisory_uid = :uid');
            $stmt->execute([':uid' => $uidOrId]);
        }
        $adv = $stmt->fetch();
        if (!$adv) {
            return null;
        }

        $cves = $this->pdo->prepare(
            'SELECT c.*, ac.vendor_severity_claim, ac.nvd_severity_claim, ac.has_discrepancy, ac.discrepancy_detail
             FROM advisory_cves ac JOIN cves c ON c.id = ac.cve_id WHERE ac.advisory_id = :id'
        );
        $cves->execute([':id' => $adv['id']]);
        $adv['cves'] = $cves->fetchAll();

        $pkgs = $this->pdo->prepare('SELECT * FROM fixed_packages WHERE advisory_id = :id ORDER BY package_name ASC');
        $pkgs->execute([':id' => $adv['id']]);
        $adv['packages'] = $pkgs->fetchAll();

        $events = $this->pdo->prepare('SELECT * FROM public_events WHERE advisory_id = :id ORDER BY revision_number DESC, id DESC');
        $events->execute([':id' => $adv['id']]);
        $adv['events'] = $events->fetchAll();

        return $adv;
    }

    public function checkPackageVersion(string $productSlug, string $releaseSlug, string $packageName, string $installedVersion): array
    {
        $relStmt = $this->pdo->prepare(
            'SELECT r.*, p.official_name, p.slug AS product_slug, p.update_command_template
             FROM releases r JOIN products p ON p.id = r.product_id
             WHERE p.slug = :ps AND r.slug = :rs'
        );
        $relStmt->execute([':ps' => $productSlug, ':rs' => $releaseSlug]);
        $release = $relStmt->fetch();

        if (!$release) {
            return [
                'status' => 'unknown_version',
                'label' => 'Unknown release or product',
                'evidence' => 'The selected product/release combination is not in the verified catalog.',
                'limits' => 'Verify the official release slug in the Systems directory.',
                'advisories' => [],
            ];
        }

        if ($release['support_status'] === 'eol') {
            return [
                'status' => 'unsupported_release',
                'label' => 'Unsupported / End-of-Life release',
                'evidence' => "{$release['official_name']} {$release['version']} reached End of Life ({$release['extended_eol_date']}).",
                'limits' => 'Vendor no longer publishes standard security patches for this release. Upgrade to a supported release.',
                'advisories' => [],
            ];
        }

        // Check source freshness
        $staleStmt = $this->pdo->query("SELECT COUNT(*) FROM source_catalog WHERE automation_status = 'automated' AND status = 'error'");
        $hasErrors = (int) $staleStmt->fetchColumn() > 0;

        $pkgStmt = $this->pdo->prepare(
            'SELECT fp.*, a.advisory_uid, a.vendor_advisory_id, a.title, a.canonical_url, a.published_at, a.vendor_severity, p.slug AS product_slug
             FROM fixed_packages fp
             JOIN advisories a ON a.id = fp.advisory_id
             LEFT JOIN products p ON p.id = a.product_id
             WHERE fp.package_name = :pkg AND (fp.release_id = :rid OR a.product_id = :pid)
             ORDER BY a.published_at DESC LIMIT 10'
        );
        $pkgStmt->execute([':pkg' => trim($packageName), ':rid' => $release['id'], ':pid' => $release['product_id']]);
        $matches = $pkgStmt->fetchAll();

        if (empty($matches)) {
            return [
                'status' => $hasErrors ? 'stale_data' : 'no_patch_identified',
                'label' => $hasErrors ? 'Stale source data — no recent patch confirmed' : 'No patch identified in reviewed sources',
                'evidence' => "No security advisory records matched package '{$packageName}' for {$release['official_name']} {$release['version']}.",
                'limits' => 'Absence of an advisory in ingested feeds does not guarantee a package is unaffected. Consult vendor repositories directly.',
                'advisories' => [],
            ];
        }

        $trimmedVer = trim($installedVersion);
        if ($trimmedVer === '') {
            return [
                'status' => 'unknown_version',
                'label' => 'Unknown version (no version supplied)',
                'evidence' => count($matches) . ' advisory record(s) found for this package.',
                'limits' => 'Provide the exact vendor package version string (including epoch/backport suffix) to compare against published fixes.',
                'advisories' => $matches,
            ];
        }

        return [
            'status' => 'patch_published',
            'label' => 'Patch published by vendor',
            'evidence' => "Vendor published fixed package version(s) for '{$packageName}' on {$release['official_name']} {$release['version']}. Compare your installed backport/epoch version '{$trimmedVer}' against the listed fixed versions.",
            'limits' => 'Public registry cannot verify whether a patch is installed on your host. Backports (e.g., Debian/Ubuntu/RHEL) must be compared using the vendor package manager.',
            'advisories' => $matches,
            'update_command' => $release['update_command_template'],
        ];
    }

    public function compareReleases(string $slugA, string $slugB): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, p.official_name, p.family
             FROM releases r JOIN products p ON p.id = r.product_id
             WHERE r.slug IN (:a, :b)'
        );
        $stmt->execute([':a' => $slugA, ':b' => $slugB]);
        $rows = $stmt->fetchAll();
        if (count($rows) !== 2) {
            return null;
        }
        return [
            'releases' => $rows,
            'basis' => 'Comparison based strictly on vendor lifecycle metadata and ingested official advisories as of ' . gmdate('Y-m-d\TH:i:s\Z') . '. Different OS families use distinct backport policies; do not infer cross-distro vulnerability equivalence from version numbers alone.',
        ];
    }

    public function getPatchTrends2025_2026(): array
    {
        $rows = $this->pdo->query(
            "SELECT SUBSTR(published_at, 1, 7) AS ym, COUNT(*) AS cnt
             FROM advisories
             WHERE published_at >= '2025-01-01' AND published_at <= '2026-12-31'
             GROUP BY SUBSTR(published_at, 1, 7)
             ORDER BY ym ASC"
        )->fetchAll();

        $byMonth = [];
        foreach ($rows as $r) {
            if (!empty($r['ym'])) {
                $byMonth[(string) $r['ym']] = (int) $r['cnt'];
            }
        }

        $series = [];
        $cumulative = 0;
        $total2025 = 0;
        $total2026 = 0;
        $peakMonth = '—';
        $peakCount = 0;

        foreach ([2025, 2026] as $year) {
            for ($m = 1; $m <= 12; $m++) {
                $ym = sprintf('%04d-%02d', $year, $m);
                $cnt = $byMonth[$ym] ?? 0;
                $cumulative += $cnt;
                if ($year === 2025) {
                    $total2025 += $cnt;
                } else {
                    $total2026 += $cnt;
                }
                if ($cnt > $peakCount) {
                    $peakCount = $cnt;
                    $peakMonth = $ym;
                }
                $series[] = [
                    'ym' => $ym,
                    'count' => $cnt,
                    'cumulative' => $cumulative,
                ];
            }
        }

        $yoyPct = $total2025 > 0 ? round((($total2026 - $total2025) / $total2025) * 100, 1) : null;

        $byFamily = $this->pdo->query(
            "SELECT COALESCE(p.family, 'other') AS family, COUNT(a.id) AS cnt
             FROM advisories a LEFT JOIN products p ON p.id = a.product_id
             GROUP BY COALESCE(p.family, 'other')
             ORDER BY cnt DESC"
        )->fetchAll();

        $bySeverity = $this->pdo->query(
            "SELECT LOWER(vendor_severity) AS severity, COUNT(*) AS cnt
             FROM advisories
             GROUP BY LOWER(vendor_severity)
             ORDER BY cnt DESC"
        )->fetchAll();

        return [
            'series' => $series,
            'total_2025' => $total2025,
            'total_2026' => $total2026,
            'total_2025_2026' => $total2025 + $total2026,
            'yoy_growth_pct' => $yoyPct,
            'peak_month' => $peakMonth,
            'peak_count' => $peakCount,
            'by_family' => $byFamily,
            'by_severity' => $bySeverity,
        ];
    }

    public function getTopPatchedPackages(int $limit = 8): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT fp.package_name, COUNT(DISTINCT fp.advisory_id) AS advisory_count
             FROM fixed_packages fp
             GROUP BY fp.package_name
             ORDER BY advisory_count DESC, fp.package_name ASC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAnnualPatchLog(int $year, ?string $productSlug = null): array
    {
        $start = sprintf('%04d-01-01 00:00:00', $year);
        $end = sprintf('%04d-12-31 23:59:59', $year);
        $where = 'a.published_at >= :start AND a.published_at <= :end';
        $params = [':start' => $start, ':end' => $end];
        if ($productSlug !== null && $productSlug !== '') {
            $where .= ' AND p.slug = :pslug';
            $params[':pslug'] = $productSlug;
        }

        $sql = "
            SELECT
                a.id, a.advisory_uid, a.vendor_advisory_id, a.title, a.vendor_severity,
                a.patch_status, a.published_at, a.canonical_url,
                p.official_name AS product_name, p.slug AS product_slug,
                r.version AS release_version,
                GROUP_CONCAT(DISTINCT fp.package_name) AS packages,
                GROUP_CONCAT(DISTINCT fp.fixed_version) AS fixed_versions,
                GROUP_CONCAT(DISTINCT c.cve_id) AS cves
            FROM advisories a
            LEFT JOIN products p ON p.id = a.product_id
            LEFT JOIN releases r ON r.id = a.release_id
            LEFT JOIN fixed_packages fp ON fp.advisory_id = a.id
            LEFT JOIN advisory_cves ac ON ac.advisory_id = a.id
            LEFT JOIN cves c ON c.id = ac.cve_id
            WHERE {$where}
            GROUP BY a.id
            ORDER BY a.published_at DESC, a.id DESC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getLatestNews(int $limit = 16): array
    {
        try {
            $stmt = $this->pdo->prepare('SELECT * FROM news_items ORDER BY published_at DESC, id DESC LIMIT :lim');
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }
}
