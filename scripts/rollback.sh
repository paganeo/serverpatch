#!/usr/bin/env bash
set -euo pipefail

# Atomic code rollback to previous release
SITE_ROOT="${1:-/home/serverpatch/htdocs/serverpatch.locall.host}"
TARGET_RELEASE="${2:?Specify release ID under releases/}"

if [ ! -d "${SITE_ROOT}/releases/${TARGET_RELEASE}" ]; then
  echo "Release ${TARGET_RELEASE} not found."
  exit 1
fi

ln -sfn "${SITE_ROOT}/releases/${TARGET_RELEASE}" "${SITE_ROOT}/current"
echo "Rolled back ${SITE_ROOT}/current -> ${TARGET_RELEASE}"
