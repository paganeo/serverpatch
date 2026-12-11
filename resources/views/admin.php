<?php

declare(strict_types=1);

use App\Support\Security;

$e = static fn(?string $v): string => Security::e($v);
?>
<h1>Admin Operations &amp; Editorial Review</h1>

<?php if (empty($isLoggedIn)): ?>
  <form class="card" action="/admin/login" method="post" style="max-width:420px;">
    <input type="hidden" name="_csrf" value="<?= $e(Security::csrfToken()) ?>">
    <h2>Sign In</h2>
    <?php if (!empty($error)): ?>
      <p style="color:var(--critical);"><?= $e($error) ?></p>
    <?php endif; ?>
    <label for="adm-user">Username</label>
    <input id="adm-user" class="form-control" type="text" name="username" required style="width:100%;margin-bottom:0.75rem;">
    <label for="adm-pass">Password</label>
    <input id="adm-pass" class="form-control" type="password" name="password" required style="width:100%;margin-bottom:0.75rem;">
    <button class="btn btn-primary" type="submit">Sign In</button>
  </form>
<?php else: ?>
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
    <span>Signed in as <strong><?= $e($adminUser) ?></strong></span>
    <form action="/admin/logout" method="post">
      <input type="hidden" name="_csrf" value="<?= $e(Security::csrfToken()) ?>">
      <button class="btn btn-sm" type="submit">Sign Out</button>
    </form>
  </div>

  <?php if (!empty($flash)): ?>
    <div class="card" style="border-color:var(--ok);"><?= $e($flash) ?></div>
  <?php endif; ?>

  <section class="card">
    <h2>Publish Auditable Editorial Correction</h2>
    <p style="font-size:0.85rem;color:var(--text-muted);">Published advisories cannot be silently overwritten. Submitting creates an append-only revision in <code>public_events</code>.</p>
    <form action="/admin/correction" method="post">
      <input type="hidden" name="_csrf" value="<?= $e(Security::csrfToken()) ?>">
      <div class="grid-2">
        <div>
          <label>Advisory ID (numeric)</label>
          <input class="form-control" type="number" name="advisory_id" required style="width:100%;">
        </div>
        <div>
          <label>New Patch Status</label>
          <select class="form-control" name="patch_status" style="width:100%;">
            <option value="published">published</option>
            <option value="unpatched">unpatched</option>
            <option value="disputed">disputed</option>
            <option value="superseded">superseded</option>
            <option value="withdrawn">withdrawn</option>
          </select>
        </div>
      </div>
      <div style="margin-top:0.75rem;">
        <label>Correction Reason</label>
        <input class="form-control" type="text" name="reason" required style="width:100%;" placeholder="e.g., Vendor issued replacement errata">
      </div>
      <button class="btn btn-primary" type="submit" style="margin-top:0.75rem;">Publish Revision</button>
    </form>
  </section>

  <section class="card">
    <h2>Recent Source Runs</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Source</th><th>Started</th><th>Status</th><th>HTTP</th><th>Fetched</th><th>Upserted</th><th>Error</th></tr></thead>
        <tbody>
          <?php foreach ($runs as $r): ?>
            <tr>
              <td><code><?= $e($r['source_key']) ?></code></td>
              <td><?= $e($r['started_at']) ?></td>
              <td><?= $e($r['status']) ?></td>
              <td><?= $e((string) ($r['http_status'] ?? '—')) ?></td>
              <td><?= (int) $r['items_fetched'] ?></td>
              <td><?= (int) $r['items_upserted'] ?></td>
              <td style="font-size:0.8rem;"><?= $e($r['error_message'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>
