<?php

declare(strict_types=1);

use App\Support\Security;

$e = static fn(?string $v): string => Security::e($v);
?>
<h1>Data Sources, Coverage Matrix &amp; Hourly SLA</h1>
<p style="color:var(--text-muted);">
  Automated connectors run every 60 minutes. If an upstream feed fails or returns empty data, the previous verified dataset is retained and the source is marked degraded.
</p>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Source</th>
        <th>Family</th>
        <th>Automation</th>
        <th>Status</th>
        <th>Last Checked (UTC)</th>
        <th>Last Success (UTC)</th>
        <th>Known Gaps / Terms</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($sources as $s): ?>
        <tr>
          <td>
            <strong><?= $e($s['name']) ?></strong>
            <div style="font-size:0.78rem;color:var(--text-muted);"><code><?= $e($s['allowed_host']) ?></code> &middot; <?= $e($s['fetch_method']) ?></div>
          </td>
          <td><?= $e($s['family']) ?></td>
          <td><?= $e($s['automation_status']) ?> (SLA <?= (int) $s['sla_minutes'] ?>m)</td>
          <td>
            <?php $cls = $s['status'] === 'healthy' ? 'ok' : ($s['status'] === 'error' ? 'critical' : 'neutral'); ?>
            <span class="chip chip-<?= $cls ?>"><?= $e($s['status']) ?></span>
          </td>
          <td><?= $e($s['last_checked_at'] ?? 'Pending') ?></td>
          <td><?= $e($s['last_success_at'] ?? 'Pending') ?></td>
          <td style="font-size:0.82rem;"><?= $e($s['known_gaps'] ?? $s['license_terms']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
