<?php

declare(strict_types=1);

use App\Support\I18n;
use App\Support\Security;

$e = static fn(?string $v): string => Security::e($v);
?>
<nav aria-label="Breadcrumb" style="font-size:0.85rem;margin-bottom:0.75rem;">
  <a href="/">Overview</a> / <a href="/systems">Systems</a> / <span><?= $e($release['official_name'] . ' ' . $release['version']) ?></span>
</nav>

<h1><?= $e($release['official_name']) ?> <?= $e($release['version']) ?></h1>
<p style="color:var(--text-muted);">
  Family: <strong><?= $e($release['family']) ?></strong> &middot;
  Provenance: <?= $e($release['data_provenance']) ?>
</p>

<div class="grid-2">
  <section class="card">
    <h2>Lifecycle &amp; Support Metadata</h2>
    <table>
      <tr><th>Support Status</th><td><span class="chip chip-<?= $release['support_status'] === 'supported' ? 'ok' : ($release['support_status'] === 'eol' ? 'critical' : 'medium') ?>"><?= $e($release['support_status']) ?></span></td></tr>
      <tr><th>Edition</th><td><?= $e($release['edition'] ?? I18n::t('not_published')) ?></td></tr>
      <tr><th>Architectures</th><td><?= $e($release['architectures'] ?? I18n::t('not_published')) ?></td></tr>
      <tr><th>Release Date</th><td><?= $e($release['release_date'] ?? I18n::t('not_published')) ?></td></tr>
      <tr><th>Standard Support EOL</th><td><?= $e($release['standard_eol_date'] ?? I18n::t('not_published')) ?></td></tr>
      <tr><th>Extended Support EOL</th><td><?= $e($release['extended_eol_date'] ?? I18n::t('not_published')) ?></td></tr>
      <tr><th>Official Lifecycle</th><td><a href="<?= $e($release['lifecycle_url']) ?>" target="_blank" rel="noopener noreferrer">Vendor Lifecycle Page</a></td></tr>
    </table>
  </section>

  <section class="card">
    <h2>Official Update Command</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Package Manager: <code><?= $e($release['package_manager'] ?? 'Vendor Tool') ?></code></p>
    <pre class="cmd-box" id="rel-cmd"><?= $e($release['update_command_template'] ?? 'Consult official vendor documentation.') ?></pre>
    <button class="btn btn-sm" type="button" data-copy-target="rel-cmd">Copy command</button>
    <a class="btn btn-sm" href="<?= $e($release['primary_source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= str_starts_with($release['slug'] ?? '', 'windows-11-') ? 'Windows 11 Update History' : (preg_match('/^(alpine-linux|azure-linux|cos-|bottlerocket-|flatcar-linux-)/', $release['slug'] ?? '') ? 'Official Security / Update References' : 'Vendor Security Advisories') ?></a>
  </section>
</div>

<section class="card">
  <h2>Recent Advisories for This Product/Release</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Advisory</th><th>Title</th><th>Severity</th><th>Status</th><th>Published (UTC)</th></tr></thead>
      <tbody>
        <?php if (empty($advisories)): ?>
          <tr><td colspan="5">No advisories ingested for this release yet.</td></tr>
        <?php else: ?>
          <?php foreach ($advisories as $a): ?>
            <tr>
              <td><a href="<?= $e(Security::advisoryUrl($a)) ?>"><?= $e($a['vendor_advisory_id']) ?></a></td>
              <td><?= $e($a['title']) ?></td>
              <td><span class="chip chip-neutral"><?= $e($a['vendor_severity']) ?></span></td>
              <td><?= $e($a['patch_status']) ?></td>
              <td><?= $e($a['published_at'] ?? 'Unknown') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
