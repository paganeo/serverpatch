<?php

declare(strict_types=1);

use App\Support\Security;

$e = static fn(?string $v): string => Security::e($v);
?>
<nav aria-label="Breadcrumb" style="font-size:0.85rem;margin-bottom:0.75rem;">
  <a href="/">Overview</a> / <a href="/advisories">Advisories</a> / <span><?= $e($advisory['vendor_advisory_id']) ?></span>
</nav>

<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;">
  <div>
    <h1><?= $e($advisory['vendor_advisory_id']) ?>: <?= $e($advisory['title']) ?></h1>
    <p style="color:var(--text-muted);margin-top:0;">
      System: <strong><?= $e($advisory['product_name'] ?? 'Server OS') ?> <?= $e($advisory['release_version'] ?? '') ?></strong> &middot;
      Published: <time><?= $e($advisory['published_at'] ?? 'Unknown') ?> UTC</time> &middot;
      Synced: <time><?= $e($advisory['synced_at']) ?> UTC</time>
    </p>
  </div>
  <a class="btn btn-primary" href="<?= $e($advisory['canonical_url']) ?>" target="_blank" rel="noopener noreferrer">Open Official Vendor Advisory &rarr;</a>
</div>

<div class="grid-2">
  <section class="card">
    <h2>Summary &amp; Evidence Attribution</h2>
    <p><?= $e($advisory['summary']) ?></p>
    <p>
      <strong>Vendor Severity:</strong> <span class="chip chip-<?= $advisory['vendor_severity'] === 'critical' ? 'critical' : 'high' ?>"><?= $e($advisory['vendor_severity']) ?></span>
      <strong>Patch Status:</strong> <span class="chip chip-<?= $advisory['patch_status'] === 'published' ? 'ok' : 'medium' ?>"><?= $e($advisory['patch_status']) ?></span>
    </p>
    <?php if (!empty($advisory['mitigation_notes'])): ?>
      <p><strong>Vendor Mitigation / Guidance:</strong> <?= $e($advisory['mitigation_notes']) ?></p>
    <?php endif; ?>
    <p style="font-size:0.82rem;color:var(--text-muted);">
      Source: <code><?= $e($advisory['source_key']) ?></code> (<?= $e($advisory['fetch_method']) ?>) &middot;
      SHA-256 Registry Hash: <code><?= $e(substr($advisory['content_hash'], 0, 16)) ?>...</code>
    </p>
  </section>

  <section class="card">
    <h2>Official Update Command</h2>
    <pre class="cmd-box" id="adv-cmd"><?= $e($advisory['update_command_template'] ?? 'Consult official vendor advisory for remediation commands.') ?></pre>
    <button class="btn btn-sm" type="button" data-copy-target="adv-cmd">Copy command</button>
    <p style="font-size:0.82rem;color:var(--text-muted);margin-top:0.75rem;">
      Note: Public advisory data confirms vendor patch publication; it cannot verify installation on a specific host without authorized inspection.
    </p>
  </section>
</div>

<section class="card">
  <h2>Linked CVEs &amp; NVD / CISA KEV Enrichment</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>CVE</th><th>CVSS v3</th><th>NVD Severity</th><th>CISA KEV</th><th>Discrepancy Check</th></tr></thead>
      <tbody>
        <?php if (empty($advisory['cves'])): ?>
          <tr><td colspan="5">No CVE identifiers linked in this vendor advisory.</td></tr>
        <?php else: ?>
          <?php foreach ($advisory['cves'] as $c): ?>
            <tr>
              <td><a href="<?= $e($c['nvd_url']) ?>" target="_blank" rel="noopener noreferrer"><strong><?= $e($c['cve_id']) ?></strong></a></td>
              <td><?= $e($c['cvss_v3_score'] !== null ? (string) $c['cvss_v3_score'] : 'Pending NVD') ?></td>
              <td><?= $e($c['nvd_severity'] ?? 'Pending') ?></td>
              <td><?= !empty($c['is_kev']) ? '<span class="chip chip-critical">CISA KEV (Due: ' . $e($c['kev_due_date']) . ')</span>' : 'No' ?></td>
              <td>
                <?php if (!empty($c['has_discrepancy'])): ?>
                  <span class="chip chip-medium">Discrepancy</span>
                  <div style="font-size:0.8rem;"><?= $e($c['discrepancy_detail']) ?></div>
                <?php else: ?>
                  Consistent
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="card">
  <h2>Fixed Packages</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Package</th><th>Arch</th><th>Fixed Version</th><th>Status</th><th>Reboot?</th></tr></thead>
      <tbody>
        <?php if (empty($advisory['packages'])): ?>
          <tr><td colspan="5">No fixed package versions listed (check vendor advisory directly).</td></tr>
        <?php else: ?>
          <?php foreach ($advisory['packages'] as $pkg): ?>
            <tr>
              <td><code><?= $e($pkg['package_name']) ?></code></td>
              <td><?= $e($pkg['architecture']) ?></td>
              <td><code><?= $e($pkg['fixed_version'] ?? 'Not fixed') ?></code></td>
              <td><span class="chip chip-neutral"><?= $e($pkg['availability_status']) ?></span></td>
              <td><?= !empty($pkg['reboot_required']) ? 'Yes (verify maintenance window)' : 'No / Check service' ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="card">
  <h2>Auditable Revision History (Append-Only)</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Rev</th><th>Event Type</th><th>Captured (UTC)</th><th>Reason</th><th>Content Hash</th></tr></thead>
      <tbody>
        <?php foreach ($advisory['events'] as $ev): ?>
          <tr>
            <td>#<?= (int) $ev['revision_number'] ?></td>
            <td><?= $e($ev['event_type']) ?></td>
            <td><?= $e($ev['captured_at']) ?></td>
            <td><?= $e($ev['revision_reason'] ?? 'Initial verified ingestion') ?></td>
            <td><code><?= $e(substr($ev['content_hash'], 0, 16)) ?>...</code></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
