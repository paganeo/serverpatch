<?php

declare(strict_types=1);

namespace App\Support;

use PDO;

final class Security
{
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function advisoryUrl(array $row): string
    {
        $productSlug = trim((string) ($row['product_slug'] ?? ''));
        $vendorAdvId = trim((string) ($row['vendor_advisory_id'] ?? ''));
        if ($productSlug !== '' && $vendorAdvId !== '') {
            return '/' . rawurlencode($productSlug) . '/notices/' . rawurlencode($vendorAdvId);
        }
        $uid = (string) ($row['advisory_uid'] ?? $row['id'] ?? '');
        return '/advisories/' . rawurlencode($uid);
    }

    public static function renderTagList(?string $csv, int $maxVisible = 4, string $variant = 'neutral', ?string $moreUrl = null): string
    {
        $items = array_values(array_filter(array_map('trim', explode(',', (string) $csv)), static fn(string $v): bool => $v !== ''));
        if (empty($items)) {
            return '<span style="color:var(--text-muted);">—</span>';
        }
        $shown = array_slice($items, 0, $maxVisible);
        $extra = count($items) - count($shown);
        $cls = $variant === 'ok' ? 'tag-pill tag-pill-ok' : 'tag-pill';
        $html = '<div class="tag-list">';
        foreach ($shown as $item) {
            $html .= '<span class="' . $cls . '">' . self::e($item) . '</span>';
        }
        if ($extra > 0) {
            $label = '+' . $extra . ' more';
            $html .= $moreUrl
                ? '<a class="tag-pill tag-pill-more" href="' . self::e($moreUrl) . '">' . $label . '</a>'
                : '<span class="tag-pill tag-pill-more">' . $label . '</span>';
        }
        $html .= '</div>';
        return $html;
    }

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_name('spa_session');
        session_start();
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::startSession();
        $expected = (string) ($_SESSION['_csrf_token'] ?? '');
        return $expected !== '' && is_string($token) && hash_equals($expected, $token);
    }

    public static function sendHeaders(bool $isNoIndex = false): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        if ($isNoIndex) {
            header('X-Robots-Tag: noindex, nofollow');
        }

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' https://www.googletagmanager.com https://pagead2.googlesyndication.com https://*.adtrafficquality.google https://static.cloudflareinsights.com",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: https://pagead2.googlesyndication.com https://www.google-analytics.com https://*.adtrafficquality.google",
            "connect-src 'self' https://www.google-analytics.com https://analytics.google.com https://pagead2.googlesyndication.com https://*.adtrafficquality.google https://cloudflareinsights.com",
            "frame-src https://googleads.g.doubleclick.net https://tpc.googlesyndication.com https://*.adtrafficquality.google",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
        header('Content-Security-Policy: ' . $csp);
    }

    public static function checkRateLimit(PDO $pdo, string $bucketKey, int $maxHits, int $windowSeconds): bool
    {
        $now = time();
        $key = hash('sha256', $bucketKey);
        $stmt = $pdo->prepare('SELECT hits, window_start FROM rate_limits WHERE bucket_key = :k');
        $stmt->execute([':k' => $key]);
        $row = $stmt->fetch();

        if (!$row || ($now - (int) $row['window_start']) >= $windowSeconds) {
            $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $sql = $driver === 'mysql'
                ? 'INSERT INTO rate_limits (bucket_key, hits, window_start) VALUES (:k, 1, :w) ON DUPLICATE KEY UPDATE hits = 1, window_start = VALUES(window_start)'
                : 'INSERT INTO rate_limits (bucket_key, hits, window_start) VALUES (:k, 1, :w) ON CONFLICT(bucket_key) DO UPDATE SET hits = 1, window_start = excluded.window_start';
            $pdo->prepare($sql)->execute([':k' => $key, ':w' => $now]);
            return true;
        }

        if ((int) $row['hits'] >= $maxHits) {
            return false;
        }

        $pdo->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE bucket_key = :k')->execute([':k' => $key]);
        return true;
    }
}
