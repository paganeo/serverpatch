# Deployment Plan & Manifest — Server Patch Atlas

## 1. Target Environment (Verified Read-Only)
- **Hostname:** `https://serverpatch.locall.host`
- **Cloudflare Zone:** `locall.host` (Account `Domains`, Zone ID `e7e48c937caa0f53023888b82be3a3a4`, SSL/TLS `Full (strict)`)
- **CloudPanel Server:** `https://cloud.velarde.dev` (CloudPanel v2.5.4, Ubuntu 22.04, Public IPv4 `159.69.37.190`)
- **PHP Version:** `PHP 8.5` (available and default on target host)
- **Database:** MariaDB/MySQL managed by CloudPanel (`serverpatch_atlas`, dedicated non-root user `serverpatch_app`)

## 2. Planned Changes & Non-Destructive Scope
- **Cloudflare:** Add single `A` record `serverpatch` -> `159.69.37.190` (DNS-only during Let's Encrypt issuance, then Proxied with `Full (strict)`). No apex, `www`, mail, or other subdomain records modified.
- **CloudPanel Site:** Create Generic PHP 8.5 site `serverpatch.locall.host` with dedicated site user `serverpatch`.
- **Nginx Vhost:** Point `root` to `/home/serverpatch/htdocs/serverpatch.locall.host/public;` and route requests via `try_files $uri $uri/ /index.php?$query_string;`. Deny access to `/.env`, `/storage`, `/src`, `/database`, `/vendor`.
- **Database:** Create database `serverpatch_atlas` and dedicated user `serverpatch_app` with privileges restricted to `serverpatch_atlas.*`.
- **Secrets:** Place `.env` in `/home/serverpatch/htdocs/serverpatch.locall.host/.env` (outside `public/` webroot).
- **Cron Job:** Hourly execution at minute 5: `/usr/bin/php8.5 /home/serverpatch/htdocs/serverpatch.locall.host/bin/worker.php >> /home/serverpatch/htdocs/serverpatch.locall.host/storage/logs/cron.log 2>&1`

## 3. Rollback Plan
- **DNS:** Delete `A serverpatch` record in Cloudflare.
- **Site/Code:** Restore previous release directory or delete `serverpatch.locall.host` site in CloudPanel (zero impact on other sites).
- **Database:** Pre-migration backup in `storage/backups/`; drop only `serverpatch_atlas` if decommissioning.
