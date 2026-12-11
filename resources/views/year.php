<?php

declare(strict_types=1);

use App\Support\Security;

$e = static fn(?string $v): string => Security::e($v);
?>
<h1><?= (int) $year ?> Annual Server Patch &amp; Package Release Log</h1>
<p style="color:var(--text-muted);">
  Complete chronological log of all <?= (int) $year ?> vendor patches, affected packages, fixed versions, and exact UTC release dates.
  Switch year: <a href="/year/2026">2026</a> &middot; <a href="/year/2025">2025</a>.
</p>

<form class="search-bar" action="/year/<?= (int) $year ?>" method="get">
  <select name="product" aria-label="Filter by OS product">
    <option value="">All Server Operating Systems</option>
    <?php foreach ($products as $p): ?>
      <option value="<?= $e($p['slug']) ?>" <?= ($productFilter ?? '') === $p['slug'] ? 'selected' : '' ?>><?= $e($p['official_name']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-primary" type="submit">Filter</button>
  <?php if (!empty($productFilter)): ?>
    <a class="btn" href="/year/<?= (int) $year ?>">Reset</a>
  <?php endif; ?>
</form>

<p style="font-size:0.875rem;color:var(--text-muted);">Showing <strong><?= count($rows) ?></strong> verified patch releases for <?= (int) $year ?>.</p>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Release Date (UTC)</th>
        <th>Advisory</th>
        <th>System / Release</th>
        <th>Packages &amp; Fixed Versions</th>
        <th>CVEs</th>
        <th>Severity</th>
        <th>Source</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="7">No patches recorded for <?= (int) $year ?> matching this filter.</td></tr>
      <?php else: ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td style="white-space:nowrap;font-family:var(--mono);font-size:0.82rem;"><?= $e($r['published_at'] ?? 'Unknown') ?></td>
            <td><a href="<?= $e(Security::advisoryUrl($r)) ?>"><strong><?= $e($r['vendor_advisory_id']) ?></strong></a></td>
            <td><?= $e($r['product_name'] ?? 'Server OS') ?> <?= $e($r['release_version'] ?? '') ?></td>
            <td style="font-family:var(--mono);font-size:0.8rem;">
              <?= $e($r['packages'] ?? '—') ?>
              <?php if (!empty($r['fixed_versions'])): ?>
                <div style="color:var(--ok);"><?= $e($r['fixed_versions']) ?></div>
              <?php endif; ?>
            </td>
            <td style="font-family:var(--mono);font-size:0.78rem;"><?= $e($r['cves'] ?? '—') ?></td>
            <td><span class="chip chip-<?= $r['vendor_severity'] === 'critical' ? 'critical' : ($r['vendor_severity'] === 'high' ? 'high' : 'neutral') ?>"><?= $e($r['vendor_severity']) ?></span></td>
            <td><a href="<?= $e($r['canonical_url']) ?>" target="_blank" rel="noopener noreferrer">Official</a></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>
