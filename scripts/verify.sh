#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${1:-https://serverpatch.locall.host}"

echo "Verifying ${BASE_URL}..."
curl -fsS -I "${BASE_URL}/health" | grep -i "200"
curl -fsS "${BASE_URL}/health" | grep -q '"status":"ok"'
curl -fsS -I "${BASE_URL}/robots.txt" | grep -i "200"
curl -fsS -I "${BASE_URL}/sitemap.xml" | grep -i "200"
curl -fsS -I "${BASE_URL}/" | grep -i "X-Frame-Options: DENY"

# Ensure private files are NOT publicly exposed
for secret_path in "/.env" "/composer.json" "/storage/logs/worker.log"; do
  code=$(curl -s -o /dev/null -w "%{http_code}" "${BASE_URL}${secret_path}")
  if [ "$code" = "200" ]; then
    echo "FAIL: ${secret_path} returned HTTP 200!"
    exit 1
  fi
done

echo "All external HTTP & security checks passed."
