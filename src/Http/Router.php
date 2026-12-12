<?php

declare(strict_types=1);

namespace App\Http;

use App\Ingest\PublicEventLog;
use App\Services\AdvisoryQueryService;
use App\Services\SitemapService;
use App\Support\Config;
use App\Support\Env;
use App\Support\I18n;
use App\Support\Security;
use PDO;

final class Router
{
    private AdvisoryQueryService $queries;

    public function __construct(private readonly PDO $pdo)
    {
        $this->queries = new AdvisoryQueryService($pdo);
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = '/' . trim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'es'], true)) {
            setcookie('spa_lang', $_GET['lang'], ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
            I18n::init($_GET['lang']);
        } else {
            I18n::init();
        }

        // Machine endpoints
        if ($path === '/health') {
            Security::sendHeaders(true);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'ok', 'time_utc' => gmdate('Y-m-d\TH:i:s\Z')]);
            return;
        }

        if ($path === '/robots.txt') {
            header('Content-Type: text/plain; charset=utf-8');
            if (Config::appEnv() !== 'production') {
                echo "User-agent: *\nDisallow: /\n";
                return;
            }
            echo "User-agent: *\n";
            echo "Allow: /\n";
            echo "Disallow: /admin\n";
            echo "Disallow: /check\n";
            echo "Disallow: /advisories?*\n";
            echo "Sitemap: " . Config::appUrl() . "/sitemap.xml\n";
            return;
        }

        if ($path === '/sitemap.xml') {
            header('Content-Type: application/xml; charset=utf-8');
            echo (new SitemapService($this->pdo))->generate();
            return;
        }

        if ($path === '/ads.txt') {
            $pubId = Config::adsensePublisherId();
            if (!$pubId) {
                http_response_code(404);
                header('Content-Type: text/plain; charset=utf-8');
                echo "ads.txt not active: verified publisher ID not configured.\n";
                return;
            }
            header('Content-Type: text/plain; charset=utf-8');
            echo "google.com, {$pubId}, DIRECT, f08c47fec0942fa0\n";
            return;
        }

        if ($path === '/.well-known/security.txt') {
            header('Content-Type: text/plain; charset=utf-8');
            echo "Contact: mailto:" . Config::securityContactEmail() . "\n";
            echo "Canonical: " . Config::appUrl() . "/.well-known/security.txt\n";
            echo "Preferred-Languages: en, es\n";
            return;
        }

        if ($path === '/feed.xml') {
            $this->renderRss();
            return;
        }
        if ($path === '/events.json') {
            header('Content-Type: application/json; charset=utf-8');
            $rows = $this->pdo->query('SELECT event_uid, event_type, source_key, vendor_advisory_id, system_label, release_label, cve_list, vendor_severity, vendor_published_at, captured_at, revision_number, content_hash, source_url FROM public_events ORDER BY id DESC LIMIT 100')->fetchAll();
            echo json_encode(['generated_utc' => gmdate('Y-m-d\TH:i:s\Z'), 'events' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            return;
        }
        if ($path === '/events.csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="server-patch-atlas-events.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['captured_at_utc', 'event_type', 'vendor_advisory_id', 'system_label', 'cve_list', 'severity', 'revision', 'content_hash', 'source_url']);
            $rows = $this->pdo->query('SELECT captured_at, event_type, vendor_advisory_id, system_label, cve_list, vendor_severity, revision_number, content_hash, source_url FROM public_events ORDER BY id DESC LIMIT 250')->fetchAll();
            foreach ($rows as $r) {
                fputcsv($out, array_values($r));
            }
            fclose($out);
            return;
        }

        // HTML Routes
        if ($path === '/') {
            Security::sendHeaders(false);
            $this->render('home', [
                'pageTitle' => 'Server Patch Atlas — Global Server OS & Patch Registry',
                'stats' => $this->queries->getOverviewStats(),
                'trends' => $this->queries->getPatchTrends2025_2026(),
                'topPackages' => $this->queries->getTopPatchedPackages(8),
                'latestNews' => $this->queries->getLatestNews(6),
                'worldMap' => $this->queries->getWorldMapStats(),
                'unpatched' => $this->queries->getCriticalUnpatchedTable(20),
            ]);
            return;
        }

        if (preg_match('#^/year/(2025|2026)$#', $path, $ym)) {
            $year = (int) $ym[1];
            $productFilter = (string) ($_GET['product'] ?? '');
            $isFiltered = $productFilter !== '';
            Security::sendHeaders($isFiltered);
            $products = $this->pdo->query('SELECT slug, official_name FROM products ORDER BY official_name ASC')->fetchAll();
            $this->render('year', [
                'pageTitle' => "{$year} Annual Server Patch & Package Release Log — Server Patch Atlas",
                'isNoIndex' => $isFiltered,
                'year' => $year,
                'productFilter' => $productFilter,
                'products' => $products,
                'rows' => $this->queries->getAnnualPatchLog($year, $productFilter ?: null),
            ]);
            return;
        }

        if ($path === '/news') {
            Security::sendHeaders(false);
            $this->render('news', [
                'pageTitle' => 'Official Security & Patch News — Server Patch Atlas',
                'news' => $this->queries->getLatestNews(40),
            ]);
            return;
        }

        if ($path === '/systems') {
            $compareA = (string) ($_GET['compare_a'] ?? '');
            $compareB = (string) ($_GET['compare_b'] ?? '');
            $isFiltered = $compareA !== '' || $compareB !== '';
            Security::sendHeaders($isFiltered);

            $rows = $this->pdo->query(
                'SELECT r.*, r.slug AS release_slug, p.official_name, p.family, p.lifecycle_url, p.primary_source_url
                 FROM releases r JOIN products p ON p.id = r.product_id
                 ORDER BY p.family ASC, p.official_name ASC, r.version DESC'
            )->fetchAll();

            $grouped = [];
            foreach ($rows as $r) {
                $grouped[$r['family']][] = $r;
            }
            $comparison = ($compareA !== '' && $compareB !== '') ? $this->queries->compareReleases($compareA, $compareB) : null;

            $this->render('systems', [
                'pageTitle' => 'Server OS Catalog & Lifecycle — Server Patch Atlas',
                'isNoIndex' => $isFiltered,
                'grouped' => $grouped,
                'allReleases' => $rows,
                'compareA' => $compareA,
                'compareB' => $compareB,
                'comparison' => $comparison,
            ]);
            return;
        }

        if (str_starts_with($path, '/releases/')) {
            $slug = rawurldecode(substr($path, strlen('/releases/')));
            $stmt = $this->pdo->prepare(
                'SELECT r.*, p.official_name, p.family, p.package_manager, p.update_command_template, p.primary_source_url
                 FROM releases r JOIN products p ON p.id = r.product_id WHERE r.slug = :slug'
            );
            $stmt->execute([':slug' => $slug]);
            $release = $stmt->fetch();
            if (!$release) {
                $this->notFound();
                return;
            }
            Security::sendHeaders(false);
            $advStmt = $this->pdo->prepare('SELECT a.*, p.slug AS product_slug FROM advisories a LEFT JOIN products p ON p.id = a.product_id WHERE a.release_id = :rid OR a.product_id = :pid ORDER BY a.published_at DESC LIMIT 25');
            $advStmt->execute([':rid' => $release['id'], ':pid' => $release['product_id']]);
            $this->render('release', [
                'pageTitle' => "{$release['official_name']} {$release['version']} — Server Patch Atlas",
                'release' => $release,
                'advisories' => $advStmt->fetchAll(),
            ]);
            return;
        }

        if ($path === '/advisories') {
            $filters = [
                'q' => (string) ($_GET['q'] ?? ''),
                'product' => (string) ($_GET['product'] ?? ''),
                'severity' => (string) ($_GET['severity'] ?? ''),
                'status' => (string) ($_GET['status'] ?? ''),
            ];
            $isFiltered = implode('', $filters) !== '';
            Security::sendHeaders($isFiltered);
            $products = $this->pdo->query('SELECT slug, official_name FROM products ORDER BY official_name ASC')->fetchAll();
            $this->render('advisories', [
                'pageTitle' => 'Security Advisories Archive — Server Patch Atlas',
                'isNoIndex' => $isFiltered,
                'filters' => $filters,
                'products' => $products,
                'advisories' => $this->queries->searchAdvisories($filters, 40, 0),
            ]);
            return;
        }

        if (preg_match('#^/([a-z0-9-]+)/notices/([^/]+)$#', $path, $nm)) {
            $productSlug = rawurldecode($nm[1]);
            $vendorAdvId = rawurldecode($nm[2]);
            $adv = $this->queries->getAdvisoryByProductAndVendorId($productSlug, $vendorAdvId);
            if (!$adv) {
                $this->notFound();
                return;
            }
            Security::sendHeaders(false);
            $this->render('advisory', [
                'pageTitle' => "{$adv['vendor_advisory_id']} — {$adv['product_name']} Security Notice | ServerPatch",
                'canonical' => Config::appUrl() . Security::advisoryUrl($adv),
                'advisory' => $adv,
                'suppressAds' => $adv['vendor_severity'] === 'critical',
            ]);
            return;
        }

        if (str_starts_with($path, '/advisories/')) {
            $uid = rawurldecode(substr($path, strlen('/advisories/')));
            $adv = $this->queries->getAdvisoryDetail($uid);
            if (!$adv) {
                $this->notFound();
                return;
            }
            Security::sendHeaders(false);
            $this->render('advisory', [
                'pageTitle' => "{$adv['vendor_advisory_id']} — ServerPatch",
                'canonical' => Config::appUrl() . Security::advisoryUrl($adv),
                'advisory' => $adv,
                'suppressAds' => $adv['vendor_severity'] === 'critical',
            ]);
            return;
        }

        if ($path === '/check') {
            Security::sendHeaders(true);
            $releases = $this->pdo->query(
                'SELECT r.slug AS release_slug, r.version, r.support_status, p.slug AS product_slug, p.official_name
                 FROM releases r JOIN products p ON p.id = r.product_id ORDER BY p.official_name ASC, r.version DESC'
            )->fetchAll();

            $result = null;
            $selectedCombo = '';
            $package = '';
            $version = '';

            if ($method === 'POST') {
                if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
                    http_response_code(403);
                    echo 'Invalid CSRF token.';
                    return;
                }
                $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
                if (!Security::checkRateLimit($this->pdo, 'check:' . $ip, 30, 60)) {
                    http_response_code(429);
                    echo 'Rate limit exceeded. Please wait before retrying.';
                    return;
                }
                $selectedCombo = (string) ($_POST['release_combo'] ?? '');
                $package = (string) ($_POST['package'] ?? '');
                $version = (string) ($_POST['version'] ?? '');
                $parts = explode('|', $selectedCombo, 2);
                if (count($parts) === 2) {
                    $result = $this->queries->checkPackageVersion($parts[0], $parts[1], $package, $version);
                }
            }

            $this->render('check', [
                'pageTitle' => 'Manual Package & Version Check — Server Patch Atlas',
                'isNoIndex' => true,
                'suppressAds' => true,
                'releases' => $releases,
                'selectedCombo' => $selectedCombo,
                'package' => $package,
                'version' => $version,
                'result' => $result,
            ]);
            return;
        }

        if ($path === '/events') {
            $page = max(1, (int) ($_GET['page'] ?? 1));
            $perPage = 100;
            $offset = ($page - 1) * $perPage;
            Security::sendHeaders($page > 1);
            $totalEvents = (int) $this->pdo->query('SELECT COUNT(*) FROM public_events')->fetchColumn();
            $stmt = $this->pdo->prepare('SELECT * FROM public_events ORDER BY id DESC LIMIT :lim OFFSET :off');
            $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $this->render('events', [
                'pageTitle' => 'Auditable Public Registry — Server Patch Atlas',
                'isNoIndex' => $page > 1,
                'events' => $stmt->fetchAll(),
                'page' => $page,
                'totalPages' => max(1, (int) ceil($totalEvents / $perPage)),
                'totalEvents' => $totalEvents,
            ]);
            return;
        }

        if ($path === '/sources') {
            Security::sendHeaders(false);
            $sources = $this->pdo->query('SELECT * FROM source_catalog ORDER BY family ASC, name ASC')->fetchAll();
            $this->render('sources', [
                'pageTitle' => 'Data Sources & Hourly SLA — Server Patch Atlas',
                'sources' => $sources,
            ]);
            return;
        }

        $staticMap = [
            '/methodology' => ['methodology', 'Data Methodology & Evidence Rules'],
            '/changelog' => ['changelog', 'Changelog'],
            '/privacy' => ['privacy', 'Privacy & Retention Policy'],
            '/terms' => ['terms', 'Terms of Use'],
            '/contact' => ['contact', 'Contact & Corrections Policy'],
        ];
        if (isset($staticMap[$path])) {
            Security::sendHeaders(false);
            $this->render('static', [
                'pageTitle' => $staticMap[$path][1] . ' — Server Patch Atlas',
                'section' => $staticMap[$path][0],
                'heading' => $staticMap[$path][1],
            ]);
            return;
        }

        if ($path === '/subscribe' && $method === 'POST') {
            Security::sendHeaders(true);
            if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
                http_response_code(403);
                echo 'Invalid CSRF token.';
                return;
            }
            $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
            $consent = !empty($_POST['consent']);
            if (!$email || !$consent) {
                http_response_code(400);
                echo 'Valid email and explicit consent are required.';
                return;
            }
            $hmac = hash_hmac('sha256', strtolower($email), Config::appKey());
            $enc = base64_encode($email); // Replace with sodium/openssl in production
            $confirm = bin2hex(random_bytes(32));
            $unsub = bin2hex(random_bytes(32));
            $now = gmdate('Y-m-d H:i:s');
            $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $sql = $driver === 'mysql'
                ? 'INSERT IGNORE INTO subscriptions (email_hmac, email_encrypted, severity_filter, consent_given_at, confirm_token, unsubscribe_token, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
                : 'INSERT OR IGNORE INTO subscriptions (email_hmac, email_encrypted, severity_filter, consent_given_at, confirm_token, unsubscribe_token, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)';
            $this->pdo->prepare($sql)->execute([$hmac, $enc, (string) ($_POST['severity_filter'] ?? 'critical'), $now, $confirm, $unsub, $now]);
            $this->render('static', [
                'pageTitle' => 'Subscription Recorded — Server Patch Atlas',
                'isNoIndex' => true,
                'suppressAds' => true,
                'section' => 'contact',
                'heading' => 'Subscription Recorded (Consent Logged)',
            ]);
            return;
        }

        if (str_starts_with($path, '/admin')) {
            $this->handleAdmin($method, $path);
            return;
        }

        $this->notFound();
    }

    private function handleAdmin(string $method, string $path): void
    {
        Security::sendHeaders(true);
        Security::startSession();

        if ($path === '/admin/login' && $method === 'POST') {
            if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
                http_response_code(403);
                echo 'Invalid CSRF';
                return;
            }
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
            if (!Security::checkRateLimit($this->pdo, 'admin_login:' . $ip, 5, 300)) {
                http_response_code(429);
                echo 'Too many login attempts.';
                return;
            }
            $user = (string) ($_POST['username'] ?? '');
            $pass = (string) ($_POST['password'] ?? '');
            $expectedUser = Env::get('ADMIN_USERNAME', 'admin') ?? 'admin';
            $expectedHash = Env::get('ADMIN_PASSWORD_HASH', '') ?? '';

            if ($expectedHash !== '' && hash_equals($expectedUser, $user) && password_verify($pass, $expectedHash)) {
                session_regenerate_id(true);
                $_SESSION['admin_user'] = $user;
                header('Location: /admin');
                return;
            }
            $this->render('admin', [
                'pageTitle' => 'Admin Login — Server Patch Atlas',
                'isNoIndex' => true,
                'suppressAds' => true,
                'isLoggedIn' => false,
                'error' => 'Invalid credentials or ADMIN_PASSWORD_HASH not configured.',
            ]);
            return;
        }

        if ($path === '/admin/logout' && $method === 'POST') {
            if (Security::verifyCsrf($_POST['_csrf'] ?? null)) {
                $_SESSION = [];
                session_destroy();
            }
            header('Location: /admin');
            return;
        }

        $isLoggedIn = !empty($_SESSION['admin_user']);
        $flash = null;

        if ($isLoggedIn && $path === '/admin/correction' && $method === 'POST') {
            if (!Security::verifyCsrf($_POST['_csrf'] ?? null)) {
                http_response_code(403);
                echo 'Invalid CSRF';
                return;
            }
            $advId = (int) ($_POST['advisory_id'] ?? 0);
            $newStatus = (string) ($_POST['patch_status'] ?? 'published');
            $reason = trim((string) ($_POST['reason'] ?? ''));
            $stmt = $this->pdo->prepare('SELECT id, patch_status, canonical_url FROM advisories WHERE id = :id');
            $stmt->execute([':id' => $advId]);
            $adv = $stmt->fetch();
            if ($adv && $reason !== '') {
                $this->pdo->prepare('UPDATE advisories SET patch_status = :st WHERE id = :id')->execute([':st' => $newStatus, ':id' => $advId]);
                (new PublicEventLog($this->pdo))->emitCorrection(
                    $advId,
                    $reason,
                    ['patch_status' => $adv['patch_status']],
                    ['patch_status' => $newStatus],
                    (string) $adv['canonical_url']
                );
                $this->pdo->prepare('INSERT INTO audit_logs (actor, action, target_ref, details_redacted, created_at) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$_SESSION['admin_user'], 'editorial_correction', "advisory:{$advId}", $reason, gmdate('Y-m-d H:i:s')]);
                $flash = "Published append-only revision for Advisory #{$advId}.";
            }
        }

        $runs = $isLoggedIn ? $this->pdo->query('SELECT * FROM source_runs ORDER BY id DESC LIMIT 30')->fetchAll() : [];
        $this->render('admin', [
            'pageTitle' => 'Admin — Server Patch Atlas',
            'isNoIndex' => true,
            'suppressAds' => true,
            'isLoggedIn' => $isLoggedIn,
            'adminUser' => $_SESSION['admin_user'] ?? null,
            'runs' => $runs,
            'flash' => $flash,
        ]);
    }

    private function renderRss(): void
    {
        header('Content-Type: application/rss+xml; charset=utf-8');
        $base = Config::appUrl();
        $rows = $this->pdo->query('SELECT * FROM public_events ORDER BY id DESC LIMIT 30')->fetchAll();
        echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        echo "<rss version=\"2.0\">\n<channel>\n";
        echo "<title>Server Patch Atlas — Public Advisory Feed</title>\n";
        echo "<link>" . htmlspecialchars($base, ENT_XML1) . "</link>\n";
        echo "<description>Verified server OS security advisories and revisions</description>\n";
        foreach ($rows as $r) {
            $title = htmlspecialchars(($r['vendor_advisory_id'] ?? '') . ' — ' . $r['system_label'], ENT_XML1);
            $link = htmlspecialchars($r['source_url'], ENT_XML1);
            $pub = gmdate(DATE_RSS, strtotime((string) $r['captured_at']) ?: time());
            echo "<item><title>{$title}</title><link>{$link}</link><pubDate>{$pub}</pubDate><guid isPermaLink=\"false\">" . htmlspecialchars($r['event_uid'], ENT_XML1) . "</guid></item>\n";
        }
        echo "</channel>\n</rss>\n";
    }

    private function render(string $view, array $data = []): void
    {
        if (!isset($data['sidebarStats'])) {
            $data['sidebarStats'] = $this->queries->getOverviewStats();
        }
        extract($data, EXTR_SKIP);
        $viewFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . $view . '.php';
        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();
        require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'layout.php';
    }

    private function notFound(): void
    {
        http_response_code(404);
        Security::sendHeaders(true);
        $this->render('static', [
            'pageTitle' => '404 Not Found — Server Patch Atlas',
            'isNoIndex' => true,
            'suppressAds' => true,
            'section' => 'contact',
            'heading' => '404 — Page Not Found',
        ]);
    }
}
