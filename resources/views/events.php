<?php

declare(strict_types=1);

use App\Support\Security;

$e = static fn(?string $v): string => Security::e($v);
?>
<h1>Auditable Public Advisory Registry</h1>
<p style="color:var(--text-muted);">
  Append-only log of verified vendor advisories and editorial corrections. SHA-256 hashes prove integrity of this registry's records (not vendor cryptographic signatures).
</p>

<div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;margin-bottom:1rem;flex-wrap:wrap;">
  <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
    <a class="btn btn-sm" href="/feed.xml">RSS 2.0 Feed</a>
    <a class="btn btn-sm" href="/events.json">Export JSON</a>
    <a class="btn btn-sm" href="/events.csv">Export CSV</a>
    <a class="btn btn-sm" href="/year/2026">2026 Annual Log</a>
  </div>
  <span style="font-size:0.85rem;color:var(--text-muted);">Total events: <strong><?= (int) ($totalEvents ?? count($events)) ?></strong> (Page <?= (int) ($page ?? 1) ?> / <?= (int) ($totalPages ?? 1) ?>)</span>
</div>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Captured (UTC)</th>
        <th>Event Type</th>
        <th>Advisory</th>
        <th>System / Release</th>
        <th>CVEs</th>
        <th>Rev</th>
        <th>SHA-256</th>
        <th>Original Source</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($events)): ?>
        <tr><td colspan="8">No public events recorded yet.</td></tr>
      <?php else: ?>
        <?php foreach ($events as $ev): ?>
          <tr>
            <td><?= $e($ev['captured_at']) ?></td>
            <td><span class="chip chip-<?= $ev['event_type'] === 'editorial_correction' ? 'medium' : 'ok' ?>"><?= $e($ev['event_type']) ?></span></td>
            <td>
              <?php if (!empty($ev['advisory_id'])): ?>
                <a href="/advisories/<?= (int) $ev['advisory_id'] ?>"><strong><?= $e($ev['vendor_advisory_id']) ?></strong></a>
              <?php else: ?>
                <?= $e($ev['vendor_advisory_id']) ?>
              <?php endif; ?>
            </td>
            <td><?= $e($ev['system_label']) ?> <?= $e($ev['release_label'] ? "({$ev['release_label']})" : '') ?></td>
            <td style="font-family:var(--mono);font-size:0.8rem;"><?= $e($ev['cve_list'] ?? '—') ?></td>
            <td>#<?= (int) $ev['revision_number'] ?></td>
            <td><code><?= $e(substr($ev['content_hash'], 0, 12)) ?></code></td>
            <td><a href="<?= $e($ev['source_url']) ?>" target="_blank" rel="noopener noreferrer">Source</a></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php if (($totalPages ?? 1) > 1): ?>
  <div style="display:flex;gap:0.5rem;margin-top:1rem;justify-content:center;">
    <?php if (($page ?? 1) > 1): ?>
      <a class="btn btn-sm" href="/events?page=<?= (int) ($page - 1) ?>">&larr; Previous</a>
    <?php endif; ?>
    <?php if (($page ?? 1) < ($totalPages ?? 1)): ?>
      <a class="btn btn-sm" href="/events?page=<?= (int) ($page + 1) ?>">Next &rarr;</a>
    <?php endif; ?>
  </div>
<?php endif; ?>
