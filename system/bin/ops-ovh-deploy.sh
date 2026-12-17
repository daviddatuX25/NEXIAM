#!/usr/bin/env bash
set -euo pipefail
umask 077

# Deploys the self-contained NEXIAM Operations Hub directly onto the OVH VPS,
# bound strictly to OVH's Tailscale interface (zero public ports exposed).

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SYSTEM_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
OVH_SSH_HOST="${NEXIAM_OVH_SSH_HOST:-nexiam-private-handoff}"
OVH_OPS_DIR="/srv/nexiam-ops-hub"
BESZEL_KEY="${1:-${BESZEL_AGENT_KEY:-}}"

OVH_TS_IP="$(ssh -o BatchMode=yes "${OVH_SSH_HOST}" "tailscale ip -4 2>/dev/null | head -n 1" || true)"
if [[ -z "${OVH_TS_IP}" ]]; then
    echo "ERROR: Tailscale is not authenticated on OVH yet." >&2
    echo "Approve the Tailscale login URL on OVH first, then re-run this script." >&2
    exit 1
fi

echo "OVH Tailscale IP: ${OVH_TS_IP}"

ssh -o BatchMode=yes "${OVH_SSH_HOST}" "sudo mkdir -p '${OVH_OPS_DIR}/docker/ops/portal' /var/lib/nexiam-goaccess && sudo chown -R ubuntu:ubuntu '${OVH_OPS_DIR}'"
scp -o BatchMode=yes \
    "${SYSTEM_DIR}/compose.ops-ovh-hub.yaml" \
    "${OVH_SSH_HOST}:${OVH_OPS_DIR}/compose.ops-ovh-hub.yaml"
scp -o BatchMode=yes \
    "${SYSTEM_DIR}/docker/ops/haproxy-docker-ro.cfg" \
    "${SYSTEM_DIR}/docker/ops/Caddyfile.ops-ovh" \
    "${OVH_SSH_HOST}:${OVH_OPS_DIR}/docker/ops/"
scp -o BatchMode=yes \
    "${SYSTEM_DIR}/docker/ops/portal/index.html" \
    "${OVH_SSH_HOST}:${OVH_OPS_DIR}/docker/ops/portal/"

IFS= read -r -d '' REMOTE_SETUP <<'REMOTE_EOF' || true
set -euo pipefail
OVH_OPS_DIR="$1"
OVH_TS_IP="$2"
BESZEL_KEY="$3"
DOCKER_GID="$(getent group docker | cut -d: -f3)"
ENV_FILE="${OVH_OPS_DIR}/.env"

if [[ ! -f "${ENV_FILE}" ]]; then
    PG_PASS="$(openssl rand -hex 24)"
    GT_SECRET="$(openssl rand -hex 32)"
    sudo tee "${ENV_FILE}" >/dev/null <<EOF
OVH_TAILSCALE_IP=${OVH_TS_IP}
DOCKER_SOCKET_GID=${DOCKER_GID}
GLITCHTIP_DB_PASSWORD=${PG_PASS}
GLITCHTIP_SECRET_KEY=${GT_SECRET}
GLITCHTIP_ALLOW_SIGNUP=true
BESZEL_AGENT_KEY=${BESZEL_KEY}
EOF
else
    TMP="$(sudo mktemp)"
    sudo cp "${ENV_FILE}" "${TMP}"
    for pair in \
      "OVH_TAILSCALE_IP=${OVH_TS_IP}" \
      "DOCKER_SOCKET_GID=${DOCKER_GID}"; do
      k="${pair%%=*}"
      sudo grep -v -E "^${k}=" "${TMP}" | sudo tee "${TMP}.next" >/dev/null || true
      sudo mv "${TMP}.next" "${TMP}"
      printf '%s\n' "${pair}" | sudo tee -a "${TMP}" >/dev/null
    done
    if [[ -n "${BESZEL_KEY}" ]]; then
      sudo grep -v -E "^BESZEL_AGENT_KEY=" "${TMP}" | sudo tee "${TMP}.next" >/dev/null || true
      sudo mv "${TMP}.next" "${TMP}"
      printf 'BESZEL_AGENT_KEY=%s\n' "${BESZEL_KEY}" | sudo tee -a "${TMP}" >/dev/null
    fi
    sudo mv "${TMP}" "${ENV_FILE}"
fi
sudo chmod 0600 "${ENV_FILE}"

sudo tee /usr/local/bin/nexiam-goaccess-stream.sh >/dev/null <<'STREAM_EOF'
#!/usr/bin/env bash
set -euo pipefail
OVH_TS_IP="$(tailscale ip -4 | head -n 1)"
mkdir -p /var/lib/nexiam-goaccess
exec docker logs -f --since 48h nexiam-icat-production-web-1 2>&1 \
    | grep --line-buffered '"http.log.access' \
    | grep --line-buffered -v '"uri":"/up"' \
    | goaccess - --log-format=CADDY --real-time-html --addr=127.0.0.1 --port=7891 --ws-url="ws://${OVH_TS_IP}:7890/ws" -o /var/lib/nexiam-goaccess/index.html
STREAM_EOF
sudo chmod +x /usr/local/bin/nexiam-goaccess-stream.sh

sudo tee /etc/systemd/system/nexiam-goaccess.service >/dev/null <<'UNIT_EOF'
[Unit]
Description=NEXIAM OVH Real-Time Caddy GoAccess Log Streamer
After=docker.service tailscaled.service
Requires=docker.service

[Service]
Type=simple
Restart=always
RestartSec=5
ExecStart=/usr/local/bin/nexiam-goaccess-stream.sh

[Install]
WantedBy=multi-user.target
UNIT_EOF

sudo systemctl daemon-reload
sudo systemctl enable --now nexiam-goaccess.service

cd "${OVH_OPS_DIR}"
PROFILES=()
if sudo grep -q -E '^BESZEL_AGENT_KEY=.+$' "${ENV_FILE}"; then
    PROFILES+=(--profile agent)
fi
sudo docker compose --env-file "${ENV_FILE}" "${PROFILES[@]}" -f compose.ops-ovh-hub.yaml up -d --remove-orphans
sudo docker compose --env-file "${ENV_FILE}" -f compose.ops-ovh-hub.yaml ps
REMOTE_EOF

ssh -o BatchMode=yes "${OVH_SSH_HOST}" "bash -c $(printf '%q' "${REMOTE_SETUP}") _ $(printf '%q' "${OVH_OPS_DIR}") $(printf '%q' "${OVH_TS_IP}") $(printf '%q' "${BESZEL_KEY}")"

echo ""
echo "OVH Operations Hub is live on Tailscale (${OVH_TS_IP}):"
echo "  Portal      : http://${OVH_TS_IP}:8088"
echo "  Beszel      : http://${OVH_TS_IP}:8090"
echo "  Dozzle      : http://${OVH_TS_IP}:8080"
echo "  GoAccess    : http://${OVH_TS_IP}:7890"
echo "  GlitchTip   : http://${OVH_TS_IP}:8000"
echo "  Uptime Kuma : http://${OVH_TS_IP}:3001"
