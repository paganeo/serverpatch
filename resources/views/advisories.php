<?php

declare(strict_types=1);

use App\Support\Security;

$e = static fn(?string $v): string => Security::e($v);
?>
<h1>Security Advisories Archive</h1>
<p style="color:var(--text-muted);">Search vendor advisories, CVEs, KB articles, and fixed package versions.</p>

<form class="search-bar" action="/advisories" method="get" role="search">
  <input type="search" name="q" value="<?= $e($filters['q'] ?? '') ?>" placeholder="CVE-2024-..., USN-..., RHSA-..., KB..., package name">
  <select name="product" aria-label="Filter by product">
    <option value="">All Systems</option>
    <?php foreach ($products as $p): ?>
      <option value="<?= $e($p['slug']) ?>" <?= ($filters['product'] ?? '') === $p['slug'] ? 'selected' : '' ?>><?= $e($p['official_name']) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="severity" aria-label="Filter by severity">
    <option value="">All Severities</option>
    <?php foreach (['critical', 'high', 'medium', 'low'] as $sev): ?>
      <option value="<?= $sev ?>" <?= ($filters['severity'] ?? '') === $sev ? 'selected' : '' ?>><?= ucfirst($sev) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="status" aria-label="Filter by patch status">
    <option value="">All Statuses</option>
    <?php foreach (['published', 'unpatched', 'disputed', 'superseded', 'withdrawn'] as $st): ?>
      <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-primary" type="submit">Filter</button>
</form>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Advisory</th>
        <th>System</th>
        <th>CVEs</th>
        <th>Severity</th>
        <th>Patch Status</th>
        <th>Published (UTC)</th>
        <th>Source</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($advisories)): ?>
        <tr><td colspan="7">No advisories matched your criteria.</td></tr>
      <?php else: ?>
        <?php foreach ($advisories as $a): ?>
          <tr>
            <td>
              <a href="<?= $e(Security::advisoryUrl($a)) ?>"><strong><?= $e($a['vendor_advisory_id']) ?></strong></a>
              <div style="font-size:0.82rem;"><?= $e($a['title']) ?></div>
            </td>
            <td style="white-space:nowrap;"><?= $e($a['product_name'] ?? 'Server OS') ?> <?= $e($a['release_version'] ?? '') ?></td>
            <td><?= Security::renderTagList($a['cves'] ?? '', 4, 'neutral', Security::advisoryUrl($a)) ?></td>
            <td>
              <span class="chip chip-<?= $a['vendor_severity'] === 'critical' ? 'critical' : ($a['vendor_severity'] === 'high' ? 'high' : 'neutral') ?>">
                <?= $e($a['vendor_severity']) ?>
              </span>
              <?php if (!empty($a['has_kev'])): ?>
                <span class="chip chip-critical">KEV</span>
              <?php endif; ?>
            </td>
            <td><span class="chip chip-<?= $a['patch_status'] === 'published' ? 'ok' : 'medium' ?>"><?= $e($a['patch_status']) ?></span></td>
            <td><?= $e($a['published_at'] ?? 'Unknown') ?></td>
            <td><a href="<?= $e($a['canonical_url']) ?>" target="_blank" rel="noopener noreferrer">Vendor</a></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
