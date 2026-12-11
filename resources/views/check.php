<?php

declare(strict_types=1);

use App\Support\Security;

$e = static fn(?string $v): string => Security::e($v);
?>
<h1>Manual Package &amp; Version Patch Check</h1>
<p style="color:var(--text-muted);">
  Query-only defensive lookup. Your package names and versions are <strong>never stored, logged, or published</strong>.
</p>

<form class="card" action="/check" method="post">
  <input type="hidden" name="_csrf" value="<?= $e(Security::csrfToken()) ?>">
  <div class="grid-2">
    <div>
      <label for="chk-release"><strong>Operating System &amp; Release</strong></label><br>
      <select id="chk-release" name="release_combo" class="form-control" style="width:100%;margin-top:0.35rem;" required>
        <option value="">Select OS Release...</option>
        <?php foreach ($releases as $r): ?>
          <?php $val = $r['product_slug'] . '|' . $r['release_slug']; ?>
          <option value="<?= $e($val) ?>" <?= ($selectedCombo ?? '') === $val ? 'selected' : '' ?>>
            <?= $e($r['official_name'] . ' ' . $r['version'] . ' (' . $r['support_status'] . ')') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="chk-pkg"><strong>Package / Component Name</strong></label><br>
      <input id="chk-pkg" type="text" name="package" class="form-control" style="width:100%;margin-top:0.35rem;" value="<?= $e($package ?? '') ?>" placeholder="e.g., openssl, openssh-server, kernel" required>
    </div>
  </div>
  <div style="margin-top:0.75rem;">
    <label for="chk-ver"><strong>Installed Version String (optional, with epoch/backport)</strong></label><br>
    <input id="chk-ver" type="text" name="version" class="form-control" style="width:100%;max-width:460px;margin-top:0.35rem;" value="<?= $e($version ?? '') ?>" placeholder="e.g., 3.0.2-0ubuntu1.18">
  </div>
  <div style="margin-top:1rem;">
    <button class="btn btn-primary" type="submit">Check Official Advisories</button>
  </div>
</form>

<?php if (!empty($result)): ?>
  <section class="card" aria-live="polite">
    <h2>Result: <span class="chip chip-<?= $result['status'] === 'patch_published' ? 'ok' : ($result['status'] === 'unsupported_release' ? 'critical' : 'medium') ?>"><?= $e($result['label']) ?></span></h2>
    <p><strong>Evidence:</strong> <?= $e($result['evidence']) ?></p>
    <p style="color:var(--text-muted);font-size:0.9rem;"><strong>Explicit Limits:</strong> <?= $e($result['limits']) ?></p>

    <?php if (!empty($result['update_command'])): ?>
      <pre class="cmd-box"><?= $e($result['update_command']) ?></pre>
    <?php endif; ?>

    <?php if (!empty($result['advisories'])): ?>
      <div class="table-wrap" style="margin-top:1rem;">
        <table>
          <thead><tr><th>Advisory</th><th>Package</th><th>Fixed Version</th><th>Published</th><th>Source</th></tr></thead>
          <tbody>
            <?php foreach ($result['advisories'] as $a): ?>
              <tr>
                <td><a href="<?= $e(Security::advisoryUrl($a)) ?>"><?= $e($a['vendor_advisory_id']) ?></a></td>
                <td><code><?= $e($a['package_name']) ?></code></td>
                <td><code><?= $e($a['fixed_version'] ?? 'Unknown') ?></code></td>
                <td><?= $e($a['published_at'] ?? 'Unknown') ?></td>
                <td><a href="<?= $e($a['canonical_url']) ?>" target="_blank" rel="noopener noreferrer">Vendor Link</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
<?php endif; ?>
