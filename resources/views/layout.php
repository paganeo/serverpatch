<?php

declare(strict_types=1);

use App\Support\Config;
use App\Support\I18n;
use App\Support\Security;

$e = static fn(?string $v): string => Security::e($v);
$ga4Id = Config::ga4MeasurementId();
$adsenseClient = Config::adsenseClientId();
$adsenseEnabled = Config::adsenseEnabled();
$canonical = $canonical ?? (Config::appUrl() . strtok($_SERVER['REQUEST_URI'] ?? '/', '?'));
$isNoIndex = $isNoIndex ?? false;
$lang = I18n::lang();
$sStats = $sidebarStats ?? ['advisories' => 0, 'cves' => 0, 'kevs' => 0, 'unpatched_critical' => 0, 'products' => 0];
?>
<!DOCTYPE html>
<html lang="<?= $e($lang) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $e($pageTitle ?? 'ServerPatch — Global Server OS & Patch Registry') ?></title>
  <meta name="description" content="<?= $e($pageDescription ?? I18n::t('site_tagline')) ?>">
  <?php if ($isNoIndex): ?>
    <meta name="robots" content="noindex, nofollow">
  <?php else: ?>
    <link rel="canonical" href="<?= $e($canonical) ?>">
  <?php endif; ?>
  <?php if ($adsenseClient): ?>
    <meta name="google-adsense-account" content="<?= $e($adsenseClient) ?>">
  <?php endif; ?>
  <link rel="alternate" type="application/rss+xml" title="ServerPatch RSS" href="<?= $e(Config::appUrl()) ?>/feed.xml">
  <link rel="stylesheet" href="/assets/app.css">
  <?php if ($ga4Id): ?>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('consent', 'default', {
        analytics_storage: 'denied',
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied'
      });
      gtag('js', new Date());
      gtag('config', '<?= $e($ga4Id) ?>', {
        send_page_view: false,
        allow_google_signals: false,
        anonymize_ip: true
      });
    </script>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= $e($ga4Id) ?>"></script>
  <?php endif; ?>
  <?php if ($adsenseEnabled && $adsenseClient && empty($suppressAds)): ?>
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?= $e($adsenseClient) ?>" crossorigin="anonymous"></script>
  <?php endif; ?>
</head>
<body>
  <a class="skip-link" href="#main-content">Skip to main content</a>

  <div class="top-disclaimer">
    <div class="container">
      <span><?= $e(I18n::t('disclaimer_banner')) ?></span>
      <span>SYNC: HOURLY &middot; UTC <time datetime="<?= gmdate('Y-m-d\TH:i:s\Z') ?>"><?= gmdate('Y-m-d H:i') ?></time></span>
    </div>
  </div>

  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="/">
        <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
          <rect x="2" y="3" width="18" height="26" rx="3" fill="#1e293b" stroke="#475569" stroke-width="1.5"/>
          <line x1="6" y1="9" x2="14" y2="9" stroke="#22c55e" stroke-width="2" stroke-linecap="round"/>
          <line x1="6" y1="15" x2="14" y2="15" stroke="#38bdf8" stroke-width="2" stroke-linecap="round"/>
          <line x1="6" y1="21" x2="12" y2="21" stroke="#f59e0b" stroke-width="2" stroke-linecap="round"/>
          <circle cx="22" cy="21" r="8" fill="#0b1118" stroke="#22c55e" stroke-width="1.5"/>
          <path d="M18.5,17.5 L25.5,24.5 M25.5,17.5 L18.5,24.5" stroke="#4ade80" stroke-width="2.2" stroke-linecap="round"/>
        </svg>
        <span>Server<span class="brand-green">Patch</span></span>
      </a>
      <nav class="primary-nav" aria-label="Primary navigation">
        <a href="/"><?= $e(I18n::t('nav_home')) ?></a>
        <a href="/systems"><?= $e(I18n::t('nav_systems')) ?></a>
        <a href="/advisories"><?= $e(I18n::t('nav_advisories')) ?></a>
        <a href="/year/2026">2026 Patch Log</a>
        <a href="/news">Security News</a>
        <a href="/events"><?= $e(I18n::t('nav_events')) ?></a>
        <a href="/sources"><?= $e(I18n::t('nav_sources')) ?></a>
        <a class="btn btn-sm" href="/check"><?= $e(I18n::t('nav_checker')) ?></a>
      </nav>
      <div class="controls-group">
        <a class="btn btn-sm" href="?lang=<?= $lang === 'en' ? 'es' : 'en' ?>"><?= $lang === 'en' ? 'ES' : 'EN' ?></a>
        <button id="theme-toggle" class="btn btn-sm" type="button" aria-label="Toggle color theme">Theme</button>
      </div>
    </div>
  </header>

  <div class="container app-shell">
    <aside class="telemetry-sidebar" aria-label="Registry telemetry">
      <div class="telemetry-card">
        <div class="telemetry-head"><span>ADVISORIES</span><span class="telemetry-val"><?= (int) $sStats['advisories'] ?></span></div>
        <div class="telemetry-bar"><span style="width:82%;background:#22c55e;"></span></div>
        <svg viewBox="0 0 180 34" width="100%" height="34" aria-hidden="true">
          <polyline fill="none" stroke="#22c55e" stroke-width="2" points="0,28 24,25 48,26 72,18 96,21 120,12 144,14 168,6 180,8"/>
        </svg>
      </div>

      <div class="telemetry-card">
        <div class="telemetry-head"><span>TRACKED CVEs</span><span class="telemetry-val" style="color:var(--accent-amber);"><?= (int) $sStats['cves'] ?></span></div>
        <div class="telemetry-bar"><span style="width:74%;background:#f59e0b;"></span></div>
        <svg viewBox="0 0 180 34" width="100%" height="34" aria-hidden="true">
          <polyline fill="none" stroke="#f59e0b" stroke-width="2" points="0,30 25,24 50,27 75,16 100,19 125,14 150,9 180,11"/>
        </svg>
      </div>

      <div class="telemetry-card">
        <div class="telemetry-head"><span>CISA KEVs</span><span class="telemetry-val" style="color:var(--accent-cyan);"><?= (int) $sStats['kevs'] ?></span></div>
        <div class="telemetry-bar"><span style="width:65%;background:#38bdf8;"></span></div>
        <svg viewBox="0 0 180 34" width="100%" height="34" aria-hidden="true">
          <polyline fill="none" stroke="#38bdf8" stroke-width="2" points="0,29 22,29 44,22 66,24 88,15 110,18 132,10 154,12 180,7"/>
        </svg>
      </div>

      <div class="telemetry-card">
        <div class="telemetry-head"><span>UNPATCHED</span><span class="telemetry-val" style="color:var(--critical);"><?= (int) $sStats['unpatched_critical'] ?></span></div>
        <div class="telemetry-bar"><span style="width:<?= min(100, max(6, (int) $sStats['unpatched_critical'] * 5)) ?>%;background:#ef4444;"></span></div>
        <div style="font-size:0.74rem;color:var(--text-muted);font-family:var(--mono);">
          OS Families: <?= (int) $sStats['products'] ?> &middot; Sync: 60m
        </div>
      </div>
    </aside>

    <main id="main-content" class="console-frame">
      <?= $content ?>

      <?php if ($adsenseEnabled && $adsenseClient && empty($suppressAds)): ?>
        <aside class="adsense-slot" aria-label="Sponsored notice">
          <ins class="adsbygoogle"
               style="display:block"
               data-ad-client="<?= $e($adsenseClient) ?>"
               data-ad-slot="auto"
               data-ad-format="auto"
               data-full-width-responsive="true"></ins>
          <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
        </aside>
      <?php endif; ?>
    </main>
  </div>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-links">
        <a href="/year/2026">2026 Patch Log</a>
        <a href="/year/2025">2025 Patch Log</a>
        <a href="/news">Security News</a>
        <a href="/sources">Data Sources &amp; Coverage</a>
        <a href="/methodology">Methodology &amp; Evidence Rules</a>
        <a href="/changelog">Changelog</a>
        <a href="/privacy">Privacy Policy</a>
        <a href="/terms">Terms of Use</a>
        <a href="/contact">Contact &amp; Corrections</a>
        <a href="/feed.xml">RSS Feed</a>
        <a href="/sitemap.xml">Sitemap</a>
      </div>
      <p>ServerPatch Atlas &mdash; Canonical: <code><?= $e(Config::appUrl()) ?></code>. Public vendor advisory registry; never claims host patch state without authorized verification.</p>
    </div>
  </footer>

  <div id="consent-banner" class="consent-banner" role="dialog" aria-label="Analytics and AdSense consent" hidden>
    <p style="margin-top:0;font-size:0.875rem;"><strong>Privacy &amp; Consent:</strong> We do not log search queries, CVE lookups, or hostnames. Allow anonymized analytics &amp; AdSense cookies?</p>
    <div style="display:flex;gap:0.5rem;">
      <button id="consent-accept" class="btn btn-primary btn-sm" type="button">Accept</button>
      <button id="consent-deny" class="btn btn-sm" type="button">Decline</button>
    </div>
  </div>

  <script src="/assets/app.js"></script>
</body>
</html>
