#!/usr/bin/env bash
set -euo pipefail

# Syncs OVH daily paired backups (/srv/nexiam-production-backups-daily) to On-Prem
# and reports status / failures to a Discord webhook when configured.

OVH_SSH_HOST="${NEXIAM_OVH_SSH_HOST:-nexiam-private-handoff}"
REMOTE_DIR="/srv/nexiam-production-backups-daily/"
LOCAL_DIR="${NEXIAM_OFFSITE_BACKUP_DIR:-$HOME/nexiam-offsite-backups/ovh}"
OPS_ENV_FILE="${NEXIAM_OPS_ENV_FILE:-$HOME/.config/nexiam/ops-hub.env}"
KEEP_LOCAL="${NEXIAM_OFFSITE_KEEP_COUNT:-14}"

if [[ -f "${OPS_ENV_FILE}" ]]; then
    # shellcheck disable=SC1090
    source "${OPS_ENV_FILE}"
fi

DISCORD_WEBHOOK="${DISCORD_OPS_WEBHOOK_URL:-}"

notify_discord() {
    local message="$1"
    [[ -n "${DISCORD_WEBHOOK}" ]] || return 0
    local escaped
    escaped="$(python3 -c 'import json,sys; print(json.dumps({"content": sys.argv[1]}))' "${message}")"
    curl -fsS -H 'Content-Type: application/json' -d "${escaped}" "${DISCORD_WEBHOOK}" >/dev/null || true
}

mkdir -p "${LOCAL_DIR}"
chmod 0700 "${LOCAL_DIR}"

if ! rsync -az --rsync-path="sudo rsync" -e "ssh -o BatchMode=yes -o ConnectTimeout=10" "${OVH_SSH_HOST}:${REMOTE_DIR}" "${LOCAL_DIR}/"; then
    notify_discord "❌ **NEXIAM Off-Site Backup Sync FAILED** on \`$(hostname)\` (could not pull from OVH)."
    exit 1
fi

LATEST_DIR="$(ls -1dt "${LOCAL_DIR}"/*/ 2>/dev/null | head -n 1 || true)"
if [[ -z "${LATEST_DIR}" || ! -f "${LATEST_DIR}SHA256SUMS" ]]; then
    notify_discord "⚠️ **NEXIAM Off-Site Backup Warning**: synced directory is missing \`SHA256SUMS\`."
    exit 1
fi

if ! (cd "${LATEST_DIR}" && sha256sum -c SHA256SUMS >/dev/null); then
    notify_discord "❌ **NEXIAM Off-Site Backup Checksum MISMATCH** in \`$(basename "${LATEST_DIR}")\`!"
    exit 1
fi

mapfile -t OLD_DIRS < <(ls -1dt "${LOCAL_DIR}"/*/ 2>/dev/null | tail -n +"$((KEEP_LOCAL + 1))")
for d in "${OLD_DIRS[@]}"; do
    rm -rf "${d}"
done

SIZE_SUMMARY="$(du -sh "${LATEST_DIR}" | cut -f1)"
SNAP_NAME="$(basename "${LATEST_DIR}")"
echo "OFFSITE_BACKUP_VERIFIED=${SNAP_NAME} (${SIZE_SUMMARY})"
notify_discord "✅ **NEXIAM Off-Site Backup Verified**: \`${SNAP_NAME}\` (${SIZE_SUMMARY}) pulled from OVH & SHA256-checked."
