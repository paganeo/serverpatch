# Server Patch Atlas

Canonical URL: `https://serverpatch.locall.host`

Server Patch Atlas is a defensive, auditable public registry of server operating system lifecycles, security advisories, CVE/KEV enrichments, and official vendor remediation commands.

## Architecture
- **Runtime**: PHP 8.3+ SSR (no heavy framework, strict CSP, PDO prepared statements).
- **Database**: MySQL/MariaDB (CloudPanel production) or SQLite (local/CI tests).
- **Ingestion (`bin/worker.php`)**: Hourly cron worker with file locking, SSRF-protected HTTPS allowlist (`SafeHttpClient`), conditional requests (`ETag` / `If-Modified-Since`), raw versioned snapshots (`storage/snapshots/`), and append-only `public_events`.
- **Key Features**:
  - World Vulnerability & Vendor Patch Map (SVG + accessible region table)
  - Critical Unpatched & Active CISA KEV Vulnerabilities table
  - Tabbed Official Update Commands card (`apt`, `dnf`, `zypper`, `freebsd-update`, `syspatch`, `PSWindowsUpdate`, `AIX/Solaris`)
  - Manual Package & Version Check (returns 5 explicit evidence states; zero query logging)
  - Auditable append-only Public Event Log + RSS 2.0 + JSON/CSV exports
  - Consent-gated Google Analytics 4 & Google AdSense modules
  - SEO: `robots.txt`, dynamic `sitemap.xml`, `ads.txt` (only when verified publisher ID is set), `/.well-known/security.txt`

## Local Setup & Tests
```bash
composer install
php bin/console migrate
php bin/console seed
php bin/console ingest cisa_kev
php bin/console sitemap
vendor/bin/phpunit
php -S 127.0.0.1:8080 -t public
```

## Hourly Cron (Production)
```cron
5 * * * * /usr/bin/php /home/serverpatch/htdocs/serverpatch.locall.host/current/bin/worker.php >> /home/serverpatch/htdocs/serverpatch.locall.host/shared/storage/logs/cron.log 2>&1
```
