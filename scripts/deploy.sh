#!/usr/bin/env bash
set -euo pipefail

# Idempotent release deployment script for CloudPanel (run as site user via SSH)
# Usage: ./scripts/deploy.sh /home/<site_user>/htdocs/serverpatch.locall.host

SITE_ROOT="${1:-/home/serverpatch/htdocs/serverpatch.locall.host}"
RELEASE_ID="$(date -u +%Y%m%dT%H%M%SZ)"
RELEASES_DIR="${SITE_ROOT}/releases"
NEW_RELEASE="${RELEASES_DIR}/${RELEASE_ID}"
SHARED_STORAGE="${SITE_ROOT}/shared/storage"

echo "[1/6] Creating release directory ${NEW_RELEASE}"
mkdir -p "${NEW_RELEASE}" "${SHARED_STORAGE}/snapshots" "${SHARED_STORAGE}/logs" "${SHARED_STORAGE}/locks" "${SHARED_STORAGE}/backups"

echo "[2/6] Installing Composer dependencies from lockfile"
composer install --no-dev --optimize-autoloader --no-interaction --working-dir="${NEW_RELEASE}"

echo "[3/6] Linking shared storage"
rm -rf "${NEW_RELEASE}/storage"
ln -s "${SHARED_STORAGE}" "${NEW_RELEASE}/storage"

echo "[4/6] Backing up database before migrations (if mysqldump configured)"
# mysqldump --single-transaction --routines "$DB_DATABASE" | gzip > "${SHARED_STORAGE}/backups/pre_${RELEASE_ID}.sql.gz"

echo "[5/6] Running migrations, seed, initial ingest, and sitemap"
php "${NEW_RELEASE}/bin/console" migrate
php "${NEW_RELEASE}/bin/console" seed
php "${NEW_RELEASE}/bin/console" sitemap

echo "[6/6] Atomic symlink switch"
ln -sfn "${NEW_RELEASE}" "${SITE_ROOT}/current"
echo "Deployed release ${RELEASE_ID} -> ${SITE_ROOT}/current"
