<?php

declare(strict_types=1);

use App\Support\Config;
use App\Support\Security;

$e = static fn(?string $v): string => Security::e($v);
?>
<h1><?= $e($heading) ?></h1>

<?php if ($section === 'methodology'): ?>
  <div class="card">
    <h2>Evidence Hierarchy</h2>
    <ol>
      <li><strong>Vendor / Project Advisories (Primary Authority):</strong> Official OS vendor feeds (Ubuntu USN, Debian Security Tracker, Red Hat Security Data, Microsoft MSRC, FreeBSD) determine package fix availability, backports, and affected releases.</li>
      <li><strong>NVD CVE 2.0 API (Enrichment):</strong> Provides CVSS v3 scores and standardized CVE descriptions. When NVD severity differs from vendor severity, both are displayed and the discrepancy is flagged.</li>
      <li><strong>CISA KEV (Exploitation Context):</strong> Highlights vulnerabilities with confirmed active exploitation in the wild.</li>
    </ol>
    <h2>Five Distinct States</h2>
    <p>Server Patch Atlas separates <em>CVE published</em>, <em>vendor advisory published</em>, <em>patch available</em>, and <em>patch installed</em>. A public registry can confirm only the first three from public evidence; it never claims a host is patched without authorized verification.</p>
  </div>
<?php elseif ($section === 'changelog'): ?>
  <div class="card">
    <h2>Service &amp; Schema Changelog</h2>
    <ul>
      <li><strong>v1.0.0 (2026-12-10):</strong> Initial release of Server Patch Atlas on <code><?= $e(Config::appUrl()) ?></code> with hourly official feed ingestion, append-only public event log, world vulnerability map, critical unpatched table, and OS-specific update command cards.</li>
    </ul>
  </div>
<?php elseif ($section === 'privacy'): ?>
  <div class="card">
    <h2>Privacy &amp; Data Retention Policy</h2>
    <ul>
      <li><strong>Zero Query Logging:</strong> Manual package/version lookups, search queries, and CVE lookups are not stored in the database, public event log, or analytics events.</li>
      <li><strong>Analytics &amp; AdSense:</strong> Disabled by default until explicit user consent. GA4 is configured without search/form parameter capture and with IP anonymization.</li>
      <li><strong>Email Subscriptions:</strong> Stored using HMAC-SHA256 deduplication and encrypted email addresses, with one-click unsubscribe.</li>
    </ul>
  </div>
<?php elseif ($section === 'terms'): ?>
  <div class="card">
    <h2>Terms of Use</h2>
    <p>Server Patch Atlas is a defensive documentation and public advisory aggregation service. All vendor advisories remain the intellectual property of their respective publishers and are linked directly to their canonical URLs. Provided "as is" without warranty; always validate patches in staging before production rollout.</p>
  </div>
<?php elseif ($section === 'contact'): ?>
  <div class="card">
    <h2>Contact &amp; Corrections Policy</h2>
    <p>To report a discrepancy, broken vendor link, or security issue with this service, contact: <code><?= $e(Config::securityContactEmail()) ?></code> (also published at <a href="/.well-known/security.txt">/.well-known/security.txt</a>).</p>
    <p>Verified corrections are published as new append-only revisions in the <a href="/events">Public Event Log</a> with reason, timestamp, and previous/new values.</p>
  </div>
<?php endif; ?>
