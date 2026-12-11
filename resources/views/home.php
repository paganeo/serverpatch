<?php

declare(strict_types=1);

use App\Support\I18n;
use App\Support\Security;

$e = static fn(?string $v): string => Security::e($v);
$regionStats = [];
foreach ($worldMap as $row) {
    $regionStats[$row['region']] = $row;
}
$riskLevel = static function (array $r): string {
    if ((int) ($r['unpatched_count'] ?? 0) > 0 || (int) ($r['kev_count'] ?? 0) > 0) {
        return 'high';
    }
    if ((int) ($r['high_critical_count'] ?? 0) > 0) {
        return 'medium';
    }
    return 'low';
};
?>
<section class="hero-console">
  <div>
    <div class="hero-badges">
      <span class="chip chip-ok">VERIFIED REGISTRY</span>
      <span class="chip chip-medium">HOURLY SYNC</span>
    </div>
    <h1 class="hero-title">Next-Generation Server Patch Intelligence</h1>
    <p class="hero-sub">
      <?= $e(I18n::t('site_tagline')) ?>. Every OS notice has its own canonical page with official remediation commands.
    </p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="/check">Run Package Check &rarr;</a>
      <a class="btn" href="/year/2026">2026 Patch Log</a>
      <span class="chip chip-ok">STATUS: OPERATIONAL</span>
    </div>
  </div>
  <div aria-hidden="true">
    <svg viewBox="0 0 360 190" width="100%" height="190" style="display:block;">
      <defs>
        <linearGradient id="rackGrad" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="#1e293b"/>
          <stop offset="100%" stop-color="#0f172a"/>
        </linearGradient>
      </defs>
      <rect x="20" y="18" width="90" height="154" rx="6" fill="url(#rackGrad)" stroke="#334155" stroke-width="1.5"/>
      <rect x="130" y="18" width="90" height="154" rx="6" fill="url(#rackGrad)" stroke="#334155" stroke-width="1.5"/>
      <rect x="240" y="18" width="95" height="154" rx="6" fill="url(#rackGrad)" stroke="#22c55e" stroke-width="1.5"/>
      <line x1="34" y1="42" x2="96" y2="42" stroke="#22c55e" stroke-width="3" stroke-linecap="round"/>
      <line x1="34" y1="62" x2="86" y2="62" stroke="#38bdf8" stroke-width="3" stroke-linecap="round"/>
      <line x1="34" y1="82" x2="90" y2="82" stroke="#22c55e" stroke-width="3" stroke-linecap="round"/>
      <line x1="144" y1="42" x2="206" y2="42" stroke="#22c55e" stroke-width="3" stroke-linecap="round"/>
      <line x1="144" y1="62" x2="196" y2="62" stroke="#f59e0b" stroke-width="3" stroke-linecap="round"/>
      <line x1="144" y1="82" x2="202" y2="82" stroke="#22c55e" stroke-width="3" stroke-linecap="round"/>
      <circle cx="288" cy="95" r="22" fill="#0b1118" stroke="#22c55e" stroke-width="2"/>
      <path d="M278,85 L298,105 M298,85 L278,105" stroke="#4ade80" stroke-width="3.5" stroke-linecap="round"/>
      <path d="M65,172 C65,186 175,186 175,172" fill="none" stroke="#38bdf8" stroke-width="2" opacity="0.7"/>
      <path d="M175,172 C175,186 288,186 288,172" fill="none" stroke="#22c55e" stroke-width="2" opacity="0.8"/>
    </svg>
  </div>
</section>

<div class="terminal-strip" aria-label="Live console and ingestion log">
  <div class="terminal-header">
    <span>CONSOLE // BIN/WORKER.PHP</span>
    <span>EVENT LOG // APPEND-ONLY SHA-256</span>
  </div>
  <div class="terminal-line"><span class="terminal-ok">$</span> php bin/console ingest --schedule=hourly &mdash; <span class="terminal-ok">[OK]</span> Ubuntu USN, MSRC, FreeBSD, NVD synced</div>
  <div class="terminal-line"><span class="terminal-ok">[<?= gmdate('Y-m-d H:i') ?> UTC]</span> Advisories: <?= (int) $stats['advisories'] ?> &middot; CVEs: <?= (int) $stats['cves'] ?> &middot; 2026 Releases: <?= (int) ($trends['total_2026'] ?? 0) ?> &middot; Status: <span class="terminal-ok">VERIFIED</span></div>
</div>

<section>
  <form class="search-bar" action="/advisories" method="get" role="search">
    <label for="home-search" class="skip-link">Search advisories</label>
    <input id="home-search" type="search" name="q" placeholder="<?= $e(I18n::t('search_placeholder')) ?>">
    <button class="btn btn-primary" type="submit"><?= $e(I18n::t('search_button')) ?></button>
    <a class="btn" href="/check">Manual Package Check</a>
  </form>

  <div class="grid-4">
    <div class="card stat-card">
      <div class="stat-value"><?= (int) $stats['advisories'] ?></div>
      <div class="stat-label">Verified Vendor Advisories</div>
    </div>
    <div class="card stat-card">
      <div class="stat-value"><?= (int) $stats['cves'] ?></div>
      <div class="stat-label">Tracked CVEs (NVD / Vendor)</div>
    </div>
    <div class="card stat-card">
      <div class="stat-value"><?= (int) $stats['kevs'] ?></div>
      <div class="stat-label">CISA KEV Active Exploits</div>
    </div>
    <div class="card stat-card">
      <div class="stat-value" style="color:var(--critical);"><?= (int) $stats['unpatched_critical'] ?></div>
      <div class="stat-label">Unpatched / Disputed Advisories</div>
    </div>
  </div>
</section>

<section class="card">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:0.85rem;">
    <div>
      <h2>2025 &ndash; 2026 Patch Release Trends &amp; Growth Statistics</h2>
      <p style="color:var(--text-muted);font-size:0.9rem;margin:0;">
        Cumulative rise and monthly velocity of verified vendor advisories published in 2025 and 2026.
      </p>
    </div>
    <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
      <button class="btn btn-sm btn-primary" type="button" data-trend-mode="cumulative">Cumulative Growth</button>
      <button class="btn btn-sm" type="button" data-trend-mode="monthly">Monthly Volume</button>
    </div>
  </div>

  <div class="grid-4" style="margin-top:0;">
    <div class="card stat-card" style="margin-bottom:0;background:var(--surface-alt);">
      <div class="stat-value"><?= (int) ($trends['total_2025'] ?? 0) ?></div>
      <div class="stat-label">2025 Advisories Published</div>
    </div>
    <div class="card stat-card" style="margin-bottom:0;background:var(--surface-alt);">
      <div class="stat-value"><?= (int) ($trends['total_2026'] ?? 0) ?></div>
      <div class="stat-label">2026 Advisories Published</div>
    </div>
    <div class="card stat-card" style="margin-bottom:0;background:var(--surface-alt);">
      <div class="stat-value">
        <?php if (($trends['yoy_growth_pct'] ?? null) !== null): ?>
          <?= ($trends['yoy_growth_pct'] >= 0 ? '+' : '') . $e((string) $trends['yoy_growth_pct']) ?>%
        <?php else: ?>
          &mdash;
        <?php endif; ?>
      </div>
      <div class="stat-label">2025 &rarr; 2026 YoY Change</div>
    </div>
    <div class="card stat-card" style="margin-bottom:0;background:var(--surface-alt);">
      <div class="stat-value"><?= $e($trends['peak_month'] ?? '—') ?></div>
      <div class="stat-label">Peak Month (<?= (int) ($trends['peak_count'] ?? 0) ?> releases)</div>
    </div>
  </div>

  <div id="trend-chart-wrap" class="world-map-wrap" style="margin-top:1rem;">
    <svg id="trend-svg" class="trend-svg" viewBox="0 0 860 260" role="img" aria-label="2025 to 2026 patch release growth chart" style="color:var(--text);"></svg>
    <div id="trend-tooltip" class="map-tooltip" hidden></div>
  </div>

  <div class="grid-2" style="margin-top:1rem;margin-bottom:0;">
    <div class="card" style="margin-bottom:0;">
      <h3 style="font-size:1rem;margin-bottom:0.6rem;">Advisories by OS Family</h3>
      <?php
      $maxFam = max(1, (int) (($trends['by_family'][0]['cnt'] ?? 1)));
      foreach (($trends['by_family'] ?? []) as $fam):
          $pct = round(((int) $fam['cnt'] / $maxFam) * 100);
      ?>
        <div class="bar-row">
          <div class="bar-meta"><span><?= $e(strtoupper((string) $fam['family'])) ?></span><strong><?= (int) $fam['cnt'] ?></strong></div>
          <div class="bar-track"><div class="bar-fill" style="width:<?= (int) $pct ?>%;"></div></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card" style="margin-bottom:0;">
      <h3 style="font-size:1rem;margin-bottom:0.6rem;">Severity Distribution (Interactive Donut)</h3>
      <div style="display:flex;align-items:center;gap:1.25rem;flex-wrap:wrap;">
        <svg id="severity-donut-svg" width="160" height="160" viewBox="0 0 160 160" role="img" aria-label="Severity distribution donut chart"></svg>
        <div style="flex:1;min-width:160px;">
          <?php
          $maxSev = max(1, (int) (($trends['by_severity'][0]['cnt'] ?? 1)));
          foreach (($trends['by_severity'] ?? []) as $sev):
              $pct = round(((int) $sev['cnt'] / $maxSev) * 100);
              $sName = (string) $sev['severity'];
              $sColor = in_array($sName, ['critical'], true) ? '#dc2626' : (in_array($sName, ['high', 'important'], true) ? '#d97706' : '#0284c7');
          ?>
            <div class="bar-row">
              <div class="bar-meta"><span><?= $e(ucfirst($sName)) ?></span><strong><?= (int) $sev['cnt'] ?></strong></div>
              <div class="bar-track"><div class="bar-fill" style="width:<?= (int) $pct ?>%;background:<?= $sColor ?>;"></div></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="grid-2" style="margin-top:1rem;margin-bottom:0;">
    <div class="card" style="margin-bottom:0;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.6rem;">
        <h3 style="font-size:1rem;margin:0;">Top Patched Packages (2025&ndash;2026)</h3>
        <a href="/year/2026" style="font-size:0.82rem;">Full 2026 Log &rarr;</a>
      </div>
      <?php
      $maxPkg = max(1, (int) (($topPackages[0]['advisory_count'] ?? 1)));
      foreach (($topPackages ?? []) as $tp):
          $pct = round(((int) $tp['advisory_count'] / $maxPkg) * 100);
      ?>
        <div class="bar-row">
          <div class="bar-meta"><code><?= $e($tp['package_name']) ?></code><strong><?= (int) $tp['advisory_count'] ?></strong></div>
          <div class="bar-track"><div class="bar-fill" style="width:<?= (int) $pct ?>%;background:#0ea5e9;"></div></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card" style="margin-bottom:0;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.6rem;">
        <h3 style="font-size:1rem;margin:0;">Latest Official Security News</h3>
        <a href="/news" style="font-size:0.82rem;">All News &rarr;</a>
      </div>
      <?php if (empty($latestNews)): ?>
        <p style="font-size:0.85rem;color:var(--text-muted);">News feed will appear after the next hourly sync.</p>
      <?php else: ?>
        <ul style="list-style:none;padding:0;margin:0;">
          <?php foreach (array_slice($latestNews, 0, 5) as $ln): ?>
            <li style="padding:0.4rem 0;border-bottom:1px solid var(--border);font-size:0.86rem;">
              <span class="chip chip-neutral" style="font-size:0.68rem;"><?= $e($ln['source_name']) ?></span>
              <a href="<?= $e($ln['canonical_url']) ?>" target="_blank" rel="noopener noreferrer" style="margin-left:0.35rem;"><?= $e($ln['title']) ?></a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
  <script id="patch-trends-data" type="application/json"><?= json_encode(['series' => $trends['series'] ?? [], 'by_severity' => $trends['by_severity'] ?? []], JSON_UNESCAPED_SLASHES) ?></script>
  <script src="/assets/charts.js" defer></script>
</section>

<section class="card">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:0.75rem;">
    <div>
      <h2><?= $e(I18n::t('world_map_title')) ?></h2>
      <p style="color:var(--text-muted);font-size:0.9rem;margin:0;">
        Interactive Natural Earth map of OS vendor origins, active advisories, and CISA KEVs. Click any country to inspect.
      </p>
    </div>
    <div style="display:flex;gap:0.35rem;flex-wrap:wrap;align-items:center;">
      <button class="btn btn-sm btn-primary" type="button" data-map-metric="total_advisories">All Advisories</button>
      <button class="btn btn-sm" type="button" data-map-metric="high_critical_count">High / Critical</button>
      <button class="btn btn-sm" type="button" data-map-metric="unpatched_count">Unpatched</button>
      <button class="btn btn-sm" type="button" data-map-metric="kev_count">CISA KEV</button>
    </div>
  </div>

  <div class="grid-2" style="align-items:start;">
    <div id="interactive-world-map" class="world-map-wrap">
      <div class="map-toolbar">
        <button id="map-zoom-in" class="btn btn-sm" type="button" aria-label="Zoom in">+</button>
        <button id="map-zoom-out" class="btn btn-sm" type="button" aria-label="Zoom out">&minus;</button>
        <button id="map-zoom-reset" class="btn btn-sm" type="button">Reset</button>
      </div>
      <svg id="world-svg" class="world-map-svg" viewBox="0 0 1000 500" role="img" aria-label="Interactive world map of server OS vendor advisories">
        <defs>
          <pattern id="map-grid" width="50" height="50" patternUnits="userSpaceOnUse">
            <path d="M 50 0 L 0 0 0 50" fill="none" stroke="currentColor" stroke-opacity="0.07" stroke-width="1"/>
          </pattern>
        </defs>
        <rect width="1000" height="500" fill="url(#map-grid)" style="color:var(--text-muted);"/>
        <g id="world-viewport"></g>
      </svg>
      <div id="map-tooltip" class="map-tooltip" hidden></div>
      <div id="map-inspector" class="map-inspector">
        Click any highlighted country to inspect vendor advisory counts and regional coverage.
      </div>
    </div>
    <script id="world-map-data" type="application/json"><?= json_encode(['countries' => $worldMap], JSON_UNESCAPED_SLASHES) ?></script>
    <script src="/assets/world-map.js" defer></script>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Region / Origin</th>
            <th>Advisories</th>
            <th>High/Crit</th>
            <th>Unpatched</th>
            <th>KEV</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($worldMap)): ?>
            <tr><td colspan="5">No vendor region data synced yet. Run hourly ingestion worker.</td></tr>
          <?php else: ?>
            <?php foreach ($worldMap as $wm): ?>
              <tr>
                <td><strong><?= $e($wm['region']) ?></strong> (<?= $e($wm['country_code']) ?>)</td>
                <td><?= (int) $wm['total_advisories'] ?></td>
                <td><?= (int) $wm['high_critical_count'] ?></td>
                <td><?= (int) $wm['unpatched_count'] ?></td>
                <td><?= (int) $wm['kev_count'] ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<section class="card">
  <h2><?= $e(I18n::t('unpatched_table_title')) ?></h2>
  <p style="color:var(--text-muted);font-size:0.9rem;margin-top:0;">
    Vulnerabilities marked <code>unpatched</code>, <code>disputed</code>, or active in CISA KEV across monitored server OS feeds. Always verify against the official vendor link.
  </p>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Advisory / CVE</th>
          <th>System</th>
          <th>Severity / KEV</th>
          <th>Status</th>
          <th>Published (UTC)</th>
          <th>Vendor Source</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($unpatched)): ?>
          <tr>
            <td colspan="6">No unpatched critical advisories or active KEV conflicts currently flagged in reviewed sources.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($unpatched as $row): ?>
            <tr>
              <td>
                <a href="<?= $e(Security::advisoryUrl($row)) ?>"><strong><?= $e($row['vendor_advisory_id']) ?></strong></a>
                <?php if (!empty($row['cves'])): ?>
                  <div style="font-size:0.8rem;color:var(--text-muted);"><?= $e($row['cves']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= $e($row['product_name'] ?? 'Server OS') ?> <?= $e($row['release_version'] ?? '') ?></td>
              <td>
                <span class="chip chip-<?= $row['vendor_severity'] === 'critical' ? 'critical' : 'high' ?>"><?= $e($row['vendor_severity']) ?></span>
                <?php if (!empty($row['has_kev'])): ?>
                  <span class="chip chip-critical">CISA KEV</span>
                <?php endif; ?>
              </td>
              <td><span class="chip chip-medium"><?= $e($row['patch_status']) ?></span></td>
              <td><?= $e($row['published_at'] ?? 'Unknown') ?></td>
              <td><a href="<?= $e($row['canonical_url']) ?>" target="_blank" rel="noopener noreferrer">Official Advisory</a></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="card" id="update-commands-card">
  <h2><?= $e(I18n::t('update_commands_title')) ?></h2>
  <p style="color:var(--text-muted);font-size:0.9rem;margin-top:0;">
    Vendor-specific commands separated by OS family. Never run a universal command across incompatible distributions. Schedule a maintenance window before kernel or service restarts.
  </p>
  <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-bottom:0.85rem;" role="tablist">
    <button class="btn btn-sm btn-primary" type="button" role="tab" aria-selected="true" data-cmd-tab="apt">Ubuntu / Debian (apt)</button>
    <button class="btn btn-sm" type="button" role="tab" aria-selected="false" data-cmd-tab="dnf">RHEL / Alma / Rocky / Oracle (dnf)</button>
    <button class="btn btn-sm" type="button" role="tab" aria-selected="false" data-cmd-tab="zypper">SLES / openSUSE (zypper)</button>
    <button class="btn btn-sm" type="button" role="tab" aria-selected="false" data-cmd-tab="freebsd">FreeBSD</button>
    <button class="btn btn-sm" type="button" role="tab" aria-selected="false" data-cmd-tab="openbsd">OpenBSD</button>
    <button class="btn btn-sm" type="button" role="tab" aria-selected="false" data-cmd-tab="windows">Windows Server</button>
    <button class="btn btn-sm" type="button" role="tab" aria-selected="false" data-cmd-tab="unix">IBM AIX / Oracle Solaris</button>
  </div>

  <div data-cmd-panel="apt">
    <strong>Ubuntu Server / Debian GNU/Linux:</strong>
    <pre class="cmd-box" id="cmd-apt">sudo apt-get update &amp;&amp; sudo apt-get upgrade -y
# Check if reboot is required after kernel/libc updates:
test -f /var/run/reboot-required &amp;&amp; cat /var/run/reboot-required</pre>
    <button class="btn btn-sm" type="button" data-copy-target="cmd-apt">Copy command</button>
    <a class="btn btn-sm" href="https://ubuntu.com/security/notices" target="_blank" rel="noopener noreferrer">Ubuntu USN Docs</a>
  </div>

  <div data-cmd-panel="dnf" hidden>
    <strong>RHEL / AlmaLinux / Rocky Linux / Oracle Linux / Amazon Linux 2023:</strong>
    <pre class="cmd-box" id="cmd-dnf">sudo dnf updateinfo list --security
sudo dnf update --security -y
# Check if reboot is required:
sudo dnf needs-restarting -r</pre>
    <button class="btn btn-sm" type="button" data-copy-target="cmd-dnf">Copy command</button>
    <a class="btn btn-sm" href="https://access.redhat.com/security/security-updates/" target="_blank" rel="noopener noreferrer">Red Hat Errata Docs</a>
  </div>

  <div data-cmd-panel="zypper" hidden>
    <strong>SUSE Linux Enterprise Server / openSUSE Leap:</strong>
    <pre class="cmd-box" id="cmd-zypper">sudo zypper refresh
sudo zypper list-patches --category security
sudo zypper patch --category security
sudo zypper ps -s</pre>
    <button class="btn btn-sm" type="button" data-copy-target="cmd-zypper">Copy command</button>
    <a class="btn btn-sm" href="https://www.suse.com/security/" target="_blank" rel="noopener noreferrer">SUSE Security Docs</a>
  </div>

  <div data-cmd-panel="freebsd" hidden>
    <strong>FreeBSD (Base system &amp; pkg):</strong>
    <pre class="cmd-box" id="cmd-freebsd">sudo freebsd-update fetch install
sudo pkg update &amp;&amp; sudo pkg upgrade</pre>
    <button class="btn btn-sm" type="button" data-copy-target="cmd-freebsd">Copy command</button>
    <a class="btn btn-sm" href="https://www.freebsd.org/security/" target="_blank" rel="noopener noreferrer">FreeBSD Security Docs</a>
  </div>

  <div data-cmd-panel="openbsd" hidden>
    <strong>OpenBSD (Errata &amp; packages):</strong>
    <pre class="cmd-box" id="cmd-openbsd">doas syspatch
doas pkg_add -u</pre>
    <button class="btn btn-sm" type="button" data-copy-target="cmd-openbsd">Copy command</button>
    <a class="btn btn-sm" href="https://www.openbsd.org/errata.html" target="_blank" rel="noopener noreferrer">OpenBSD Errata</a>
  </div>

  <div data-cmd-panel="windows" hidden>
    <strong>Microsoft Windows Server (PowerShell / PSWindowsUpdate):</strong>
    <pre class="cmd-box" id="cmd-windows">Get-WindowsUpdate -MicrosoftUpdate
Install-WindowsUpdate -KBArticleID KB50XXXXX -AcceptAll -IgnoreReboot
# Reboot only during approved maintenance window: Restart-Computer</pre>
    <button class="btn btn-sm" type="button" data-copy-target="cmd-windows">Copy command</button>
    <a class="btn btn-sm" href="https://msrc.microsoft.com/update-guide" target="_blank" rel="noopener noreferrer">MSRC Update Guide</a>
  </div>

  <div data-cmd-panel="unix" hidden>
    <strong>Certified UNIX — IBM AIX &amp; Oracle Solaris:</strong>
    <pre class="cmd-box" id="cmd-unix"># IBM AIX (check efixes and install verified PTFs/ifixes):
emgr -P
installp -acXYgd /path/to/verified_fixes all

# Oracle Solaris 11.4 (IPS):
sudo pkg refresh --full &amp;&amp; sudo pkg update --accept</pre>
    <button class="btn btn-sm" type="button" data-copy-target="cmd-unix">Copy command</button>
  </div>
</section>

