<?php

declare(strict_types=1);

use App\Support\I18n;
use App\Support\Security;

$e = static fn(?string $v): string => Security::e($v);
$familyLabels = [
    'linux' => 'Linux Server & Container Host Distributions',
    'unix' => 'Certified UNIX Systems (SUS / POSIX)',
    'unix_like' => 'Unix-Like Operating Systems (BSD)',
    'windows' => 'Microsoft Windows Server',
    'virtualization' => 'Secondary Scope: Virtualization, Hypervisors & Container Runtimes',
];
?>
<h1>Server Operating Systems &amp; Lifecycle Catalog</h1>
<p style="color:var(--text-muted);">
  Certified UNIX systems are strictly separated from Unix-like (BSD) systems, and virtualization/container platforms are labeled as a secondary scope. Missing vendor dates are marked <em><?= $e(I18n::t('not_published')) ?></em>.
</p>

<section class="card">
  <h2>Compare Two Releases</h2>
  <form action="/systems" method="get" style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
    <select class="form-control" name="compare_a" aria-label="First release">
      <option value="">Select Release A...</option>
      <?php foreach ($allReleases as $r): ?>
        <option value="<?= $e($r['slug']) ?>" <?= ($compareA ?? '') === $r['slug'] ? 'selected' : '' ?>>
          <?= $e($r['official_name'] . ' ' . $r['version']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select class="form-control" name="compare_b" aria-label="Second release">
      <option value="">Select Release B...</option>
      <?php foreach ($allReleases as $r): ?>
        <option value="<?= $e($r['slug']) ?>" <?= ($compareB ?? '') === $r['slug'] ? 'selected' : '' ?>>
          <?= $e($r['official_name'] . ' ' . $r['version']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-primary" type="submit">Compare</button>
  </form>
  <?php if (!empty($comparison)): ?>
    <div style="margin-top:1rem;">
      <p style="font-size:0.85rem;color:var(--text-muted);"><?= $e($comparison['basis']) ?></p>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Product</th><th>Version</th><th>Status</th><th>Standard EOL</th><th>Extended EOL</th></tr></thead>
          <tbody>
            <?php foreach ($comparison['releases'] as $cr): ?>
              <tr>
                <td><?= $e($cr['official_name']) ?></td>
                <td><?= $e($cr['version']) ?></td>
                <td><span class="chip chip-neutral"><?= $e($cr['support_status']) ?></span></td>
                <td><?= $e($cr['standard_eol_date'] ?? I18n::t('not_published')) ?></td>
                <td><?= $e($cr['extended_eol_date'] ?? I18n::t('not_published')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</section>

<?php foreach ($grouped as $family => $items): ?>
  <section class="card">
    <h2><?= $e($familyLabels[$family] ?? ucfirst($family)) ?></h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Product</th>
            <th>Release</th>
            <th>Edition / Arch</th>
            <th>Status</th>
            <th>Standard EOL</th>
            <th>Extended EOL</th>
            <th>Primary Source</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><strong><?= $e($item['official_name']) ?></strong></td>
              <td><a href="/releases/<?= $e(rawurlencode($item['release_slug'])) ?>"><?= $e($item['version']) ?></a></td>
              <td><?= $e(trim(($item['edition'] ?? '') . ' ' . ($item['architectures'] ? "({$item['architectures']})" : ''))) ?></td>
              <td>
                <?php
                  $st = $item['support_status'];
                  $cls = $st === 'supported' ? 'ok' : ($st === 'eol' ? 'critical' : 'medium');
                ?>
                <span class="chip chip-<?= $cls ?>"><?= $e($st) ?></span>
              </td>
              <td><?= $e($item['standard_eol_date'] ?? I18n::t('not_published')) ?></td>
              <td><?= $e($item['extended_eol_date'] ?? I18n::t('not_published')) ?></td>
              <td>
                <a href="<?= $e($item['lifecycle_url']) ?>" target="_blank" rel="noopener noreferrer">Lifecycle</a>
                <?php if (!empty($item['primary_source_url']) && preg_match('/^(windows-11|alpine-linux|azure-linux|cos-|bottlerocket-|flatcar-linux-)/', $item['release_slug'])): ?>
                  <br><a href="<?= $e($item['primary_source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= str_starts_with($item['release_slug'], 'windows-11-') ? 'Update history' : 'Security / updates' ?></a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endforeach; ?>
