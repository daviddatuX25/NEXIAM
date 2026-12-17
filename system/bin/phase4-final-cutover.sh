#!/usr/bin/env bash
set +x
set -euo pipefail
umask 077

# NEXIAM Phase 4 — Guided Final Cutover & Dual-Deployment Script (OVH + On-Prem)
#
# Run cleanly on THIS computer (`NEXIAM-unified-candidate` host):
#   Interactive guided wizard (asks provider verification questions + prompts safely):
#     ./system/bin/phase4-final-cutover.sh
#
#   Preflight / non-interactive using an existing outside-repo chmod 0600 file:
#     ./system/bin/phase4-final-cutover.sh --secrets ~/.config/nexiam/phase4-secrets.env --check-only
#     ./system/bin/phase4-final-cutover.sh --secrets ~/.config/nexiam/phase4-secrets.env

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SYSTEM_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
REPO_DIR="$(cd "${SYSTEM_DIR}/.." && pwd)"

OVH_SSH_HOST="${NEXIAM_OVH_SSH_HOST:-nexiam-private-handoff}"
OVH_ENV_PATH="${NEXIAM_OVH_ENV_PATH:-/srv/nexiam-cmi-handoff-private-20261111/development-20261112/production-secrets-20261113/production-app-cmi.env}"
OVH_CODE_DIR="${NEXIAM_OVH_CODE_DIR:-/srv/nexiam-cmi-handoff-private-20261111/development-20261112/production-app-code-20261113}"
OVH_URL="${NEXIAM_OVH_URL:-https://icat.ispsctagudin.online}"

ONPREM_ENV_PATH="${NEXIAM_ONPREM_ENV_PATH:-/home/user/.config/nexiam/onprem-production.env}"
ONPREM_URL="${NEXIAM_ONPREM_URL:-https://nexiam.dxtechph.online}"

DEFAULT_SECRETS_FILE="${HOME}/.config/nexiam/phase4-secrets.env"
SECRETS_FILE=""
CHECK_ONLY=0
SKIP_VOICE_SYNC=0

while [[ $# -gt 0 ]]; do
    case "$1" in
        --help|-h)
            sed -n '4,18p' "${BASH_SOURCE[0]}"
            exit 0
            ;;
        --secrets)
            SECRETS_FILE="${2:-}"
            shift 2
            ;;
        --check-only)
            CHECK_ONLY=1
            shift
            ;;
        --skip-voice-sync)
            SKIP_VOICE_SYNC=1
            shift
            ;;
        *)
            printf 'Unknown option: %s (use --help)\n' "$1" >&2
            exit 2
            ;;
    esac
done

log() {
    printf '\n==> [phase4-cutover] %s\n' "$1"
}

fail() {
    printf 'ERROR: %s\n' "$1" >&2
    exit 1
}

ask_yn() {
    local prompt="$1" default="${2:-n}" reply
    local hint="[y/N]"
    [[ "${default}" == "y" ]] && hint="[Y/n]"
    read -r -p "${prompt} ${hint}: " reply || true
    reply="${reply:-$default}"
    [[ "${reply,,}" == "y" || "${reply,,}" == "yes" ]]
}

prompt_val() {
    local varname="$1" label="$2" default="${3:-}" reply
    if [[ -n "${default}" ]]; then
        read -r -p "${label} [${default}]: " reply || true
    else
        read -r -p "${label}: " reply || true
    fi
    printf -v "${varname}" '%s' "${reply:-$default}"
}

prompt_secret() {
    local varname="$1" label="$2" reply=""
    printf '%s (hidden input): ' "${label}"
    IFS= read -r -s reply || true
    printf '\n'
    printf -v "${varname}" '%s' "${reply}"
}

format_env_line() {
    local key="$1" val="$2"
    val="${val//\\/\\\\}"
    val="${val//\"/\\\"}"
    val="${val//\$/\\\$}"
    printf '%s="%s"\n' "${key}" "${val}"
}

run_interactive_wizard() {
    local target_file="${SECRETS_FILE:-${DEFAULT_SECRETS_FILE}}"
    mkdir -p "$(dirname "${target_file}")"
    chmod 0700 "$(dirname "${target_file}")"

    cat <<'INTRO'

===========================================================================
  NEXIAM Phase 4 — Final Secrets & Dual-Deployment Wizard
  Targets:
    - OVH Production : https://icat.ispsctagudin.online
    - On-Prem        : https://nexiam.dxtechph.online
  Jitsi stays OFF (ONLINE_CONSULTATION_ENABLED=false).
===========================================================================
INTRO

    # 1. PLUNK SMTP
    cat <<'PLUNK_GUIDE'

--- [1/3] Plunk Transactional Email (SMTP) Check --------------------------
Before entering keys, verify in Plunk (next.useplunk.com or app.useplunk.com):
  1. Sending domain (e.g. ispsctagudin.online / nexiam.dxtechph.online) has
     VERIFIED SPF / DKIM DNS records.
  2. Secret API Key (starts with `sk_...`) is copied from Project -> API Keys.
  3. Host mapping:
       - Plunk v2 (next.useplunk.com): host `next-smtp.useplunk.com`, port `2587` or `587`
       - Plunk v1 (app.useplunk.com) : host `smtp.useplunk.com`, port `587` (username `plunk`)
---------------------------------------------------------------------------
PLUNK_GUIDE
    ask_yn "Have you finished domain verification & API key setup on Plunk?" "n" \
        || fail "Complete Plunk setup first, then re-run this script."

    local mail_host mail_port mail_scheme mail_user mail_pass mail_from mail_name
    prompt_val mail_host "Plunk SMTP host" "next-smtp.useplunk.com"
    prompt_val mail_port "Plunk SMTP port (2587, 587, or 465)" "587"
    prompt_val mail_scheme "SMTP scheme (smtp, smtps, or null)" "smtp"
    prompt_val mail_user "Plunk SMTP username" "plunk"
    prompt_secret mail_pass "Plunk Secret API Key (sk_...)"
    [[ -n "${mail_pass}" ]] || fail "Plunk SMTP password / API key cannot be empty."
    prompt_val mail_from "Verified Sender Email Address" "admissions@ispsctagudin.online"
    prompt_val mail_name "Sender Display Name" "ISPSC Tagudin Admissions | NEXIAM"

    local opening_alerts="false"
    if ask_yn "Enable public Application Opening Alerts once Plunk email is live?" "y"; then
        opening_alerts="true"
    fi

    # 2. GOOGLE OAUTH (2025/2026 Google Auth Platform UI)
    cat <<OAUTH_GUIDE

--- [2/3] Google Sign-In (Google Auth Platform — Latest Console UI) -------
Optional: allows staff to link/sign in with Google accounts.
In https://console.cloud.google.com/ -> left menu -> **Google Auth Platform**:
  1. Branding: Set App name, support email, and Authorized domains:
       ispsctagudin.online, dxtechph.online
  2. Audience: Select External (publish or add test users) or Internal.
     NOTE: NEXIAM config/ciam.php currently restricts allowed domains to
     ['gmail.com'] unless you add ispsc.edu.ph there.
  3. Clients -> + CREATE CLIENT -> Application type: Web application
     - Authorized JavaScript origins (add BOTH):
         ${OVH_URL}
         ${ONPREM_URL}
     - Authorized redirect URIs (add BOTH exact URLs):
         ${OVH_URL}/auth/google/callback
         ${ONPREM_URL}/auth/google/callback
---------------------------------------------------------------------------
OAUTH_GUIDE
    local setup_google=0 google_id="" google_secret=""
    if ask_yn "Configure Google OAuth Client ID & Secret now?" "n"; then
        setup_google=1
        ask_yn "Have you created the Web Client with BOTH callback URIs on Google Auth Platform?" "n" \
            || fail "Finish creating the Google OAuth Web Client first, then re-run."
        prompt_val google_id "Google OAuth Client ID" ""
        prompt_secret google_secret "Google OAuth Client Secret"
        [[ -n "${google_id}" && -n "${google_secret}" ]] || fail "Google OAuth Client ID and Secret are both required."
    fi

    # 3. XIAM AI PROVIDER KEY
    cat <<'AI_GUIDE'

--- [3/3] Xiam AI Assistant Live Provider Key -----------------------------
You have two options:
  Option A (Recommended): Configure & switch models anytime inside NEXIAM UI:
    Setup -> AI Control Center -> Configure Provider & Model -> Sync Official Rates.
  Option B: Set a fallback server-wide API key in .env right now.
NOTE: Xiam keeps XIAM_AI_GATEWAY=laravel cleanly ready either way.
AI_GUIDE
    local ai_provider ai_model ai_env_key_name="" ai_env_key_val=""
    prompt_val ai_provider "Default Xiam provider fallback (openrouter|openai|gemini|anthropic|deepseek)" "openrouter"
    case "${ai_provider}" in
        openrouter) ai_env_key_name="OPENROUTER_API_KEY"; prompt_val ai_model "Default model ID" "openai/gpt-4o-mini" ;;
        openai)     ai_env_key_name="OPENAI_API_KEY";     prompt_val ai_model "Default model ID" "gpt-4o-mini" ;;
        gemini)     ai_env_key_name="GEMINI_API_KEY";     prompt_val ai_model "Default model ID" "gemini-2.5-flash" ;;
        anthropic)  ai_env_key_name="ANTHROPIC_API_KEY";  prompt_val ai_model "Default model ID" "claude-3-5-haiku-latest" ;;
        deepseek)   ai_env_key_name="DEEPSEEK_API_KEY";   prompt_val ai_model "Default model ID" "deepseek-chat" ;;
        *) fail "Unsupported XIAM_AI_PROVIDER: ${ai_provider}" ;;
    esac
    if ask_yn "Enter ${ai_env_key_name} into .env right now? (Choose 'n' if entering custom key via AI Control Center UI)" "y"; then
        prompt_secret ai_env_key_val "${ai_env_key_name}"
    fi

    local tmp_out
    tmp_out="$(mktemp)"
    {
        printf '# Generated by phase4-final-cutover.sh on %s\n' "$(date -Iseconds)"
        format_env_line MAIL_MAILER smtp
        format_env_line MAIL_HOST "${mail_host}"
        format_env_line MAIL_PORT "${mail_port}"
        format_env_line MAIL_SCHEME "${mail_scheme}"
        format_env_line MAIL_USERNAME "${mail_user}"
        format_env_line MAIL_PASSWORD "${mail_pass}"
        format_env_line MAIL_FROM_ADDRESS "${mail_from}"
        format_env_line MAIL_FROM_NAME "${mail_name}"
        format_env_line NEXIAM_MAIL_MAILER smtp
        format_env_line NEXIAM_MAIL_HOST "${mail_host}"
        format_env_line NEXIAM_MAIL_PORT "${mail_port}"
        format_env_line NEXIAM_MAIL_SCHEME "${mail_scheme}"
        format_env_line NEXIAM_MAIL_USERNAME "${mail_user}"
        format_env_line NEXIAM_MAIL_PASSWORD "${mail_pass}"
        format_env_line NEXIAM_MAIL_FROM_ADDRESS "${mail_from}"
        format_env_line NEXIAM_MAIL_FROM_NAME "${mail_name}"
        format_env_line APPLICATION_OPENING_ALERTS_ENABLED "${opening_alerts}"
        format_env_line ONLINE_CONSULTATION_ENABLED false
        format_env_line XIAM_AI_GATEWAY laravel
        format_env_line XIAM_AI_PROVIDER "${ai_provider}"
        format_env_line XIAM_AI_MODEL "${ai_model}"
        if [[ -n "${ai_env_key_val}" ]]; then
            format_env_line "${ai_env_key_name}" "${ai_env_key_val}"
        fi
        if [[ "${setup_google}" == "1" ]]; then
            format_env_line GOOGLE_CLIENT_ID "${google_id}"
            format_env_line GOOGLE_CLIENT_SECRET "${google_secret}"
            format_env_line NEXIAM_GOOGLE_CLIENT_ID "${google_id}"
            format_env_line NEXIAM_GOOGLE_CLIENT_SECRET "${google_secret}"
        fi
    } > "${tmp_out}"
    chmod 0600 "${tmp_out}"
    mv "${tmp_out}" "${target_file}"
    SECRETS_FILE="${target_file}"

    printf '\nSaved protected cutover file cleanly to %s (chmod 0600).\n' "${SECRETS_FILE}"
    if ! ask_yn "Proceed now with CI build & dual deployment to OVH + On-Prem?" "n"; then
        printf '\nPaused safely before deploy. When ready, run:\n  ./system/bin/phase4-final-cutover.sh --secrets %s\n' "${SECRETS_FILE}"
        exit 0
    fi
}

if [[ -z "${SECRETS_FILE}" ]]; then
    run_interactive_wizard
fi

[[ -f "${SECRETS_FILE}" && ! -L "${SECRETS_FILE}" ]] || fail "Secrets file must exist and not be a symlink: ${SECRETS_FILE}"
case "$(realpath "${SECRETS_FILE}")" in
    "${REPO_DIR}"/*) fail "Secrets file must live outside the repository: ${SECRETS_FILE}" ;;
esac

REQUIRED_KEYS=(
    MAIL_MAILER
    MAIL_HOST
    MAIL_USERNAME
    MAIL_PASSWORD
    MAIL_FROM_ADDRESS
    XIAM_AI_GATEWAY
    XIAM_AI_PROVIDER
    XIAM_AI_MODEL
    APPLICATION_OPENING_ALERTS_ENABLED
)

log "Validating required cutover keys in ${SECRETS_FILE} (values are never echoed)"
for key in "${REQUIRED_KEYS[@]}"; do
    val="$(grep -E "^${key}=" "${SECRETS_FILE}" | tail -n 1 | cut -d '=' -f 2- || true)"
    [[ -n "${val}" && "${val}" != '""' && "${val}" != "''" ]] || fail "Missing or empty cutover key: ${key}"
done

if [[ "${CHECK_ONLY}" == "1" ]]; then
    log "Preflight check passed. Testing SSH + env reachability..."
    ssh -o BatchMode=yes -o ConnectTimeout=8 "${OVH_SSH_HOST}" "sudo test -f '${OVH_ENV_PATH}' && echo 'OVH env OK'"
    test -f "${ONPREM_ENV_PATH}" && echo "On-Prem env OK"
    log "Check-only complete (no files changed, no deploy executed)."
    exit 0
fi

upsert_env_with_redirect() {
    local target="$1" src="$2" domain_url="$3" perms="$4"
    local tmp
    tmp="$(mktemp)"
    cp "${target}" "${target}.bak.$(date +%Y%m%d%H%M%S)"
    cp "${target}" "${tmp}"
    while IFS= read -r line || [[ -n "$line" ]]; do
        [[ -z "$line" || "$line" == \#* ]] && continue
        local k="${line%%=*}"
        grep -v -E "^${k}=" "${tmp}" > "${tmp}.next" || true
        mv "${tmp}.next" "${tmp}"
        printf '%s\n' "${line}" >> "${tmp}"
    done < "${src}"
    if grep -q -E '^GOOGLE_CLIENT_ID=' "${src}"; then
        for rk in GOOGLE_REDIRECT_URI NEXIAM_GOOGLE_REDIRECT_URI; do
            grep -v -E "^${rk}=" "${tmp}" > "${tmp}.next" || true
            mv "${tmp}.next" "${tmp}"
            format_env_line "${rk}" "${domain_url%/}/auth/google/callback" >> "${tmp}"
        done
    fi
    chmod "${perms}" "${tmp}"
    mv "${tmp}" "${target}"
}

log "1/5 Updating On-Prem protected runtime env (${ONPREM_ENV_PATH})"
[[ -f "${ONPREM_ENV_PATH}" ]] || fail "Missing on-prem env: ${ONPREM_ENV_PATH}"
upsert_env_with_redirect "${ONPREM_ENV_PATH}" "${SECRETS_FILE}" "${ONPREM_URL}" "0600"

log "2/5 Updating OVH protected runtime env (${OVH_ENV_PATH})"
ssh -o BatchMode=yes "${OVH_SSH_HOST}" "sudo cp '${OVH_ENV_PATH}' '${OVH_ENV_PATH}.bak.$(date +%Y%m%d%H%M%S)'"
REMOTE_SCRIPT="$(cat <<'REMOTE_EOF'
set -euo pipefail
TARGET="$1"
DOMAIN_URL="$2"
TMP="$(mktemp)"
UPDATES="$(mktemp)"
cat > "${UPDATES}"
cp "${TARGET}" "${TMP}"
while IFS= read -r line || [[ -n "$line" ]]; do
    [[ -z "$line" || "$line" == \#* ]] && continue
    k="${line%%=*}"
    grep -v -E "^${k}=" "${TMP}" > "${TMP}.next" || true
    mv "${TMP}.next" "${TMP}"
    printf '%s\n' "${line}" >> "${TMP}"
done < "${UPDATES}"
if grep -q -E '^GOOGLE_CLIENT_ID=' "${UPDATES}"; then
    for rk in GOOGLE_REDIRECT_URI NEXIAM_GOOGLE_REDIRECT_URI; do
        grep -v -E "^${rk}=" "${TMP}" > "${TMP}.next" || true
        mv "${TMP}.next" "${TMP}"
        printf '%s="%s/auth/google/callback"\n' "${rk}" "${DOMAIN_URL%/}" >> "${TMP}"
    done
fi
chmod 0400 "${TMP}"
chown root:root "${TMP}"
mv "${TMP}" "${TARGET}"
rm -f "${UPDATES}"
REMOTE_EOF
)"
ssh -o BatchMode=yes "${OVH_SSH_HOST}" "sudo bash -c $(printf '%q' "${REMOTE_SCRIPT}") _ $(printf '%q' "${OVH_ENV_PATH}") $(printf '%q' "${OVH_URL}")" < "${SECRETS_FILE}"

if [[ "${SKIP_VOICE_SYNC}" == "0" ]]; then
    log "3/5 Checking Xiam voice cache & running CI/CD immutable release build"
    (cd "${SYSTEM_DIR}" && npm run voice:check)
fi

cd "${REPO_DIR}"
./system/bin/ci-release.sh build
./system/bin/ci-release.sh export

GIT_SHA="$(git -C "${REPO_DIR}" rev-parse --short=12 HEAD)"
DIRTY_FLAG="$(git -C "${REPO_DIR}" status --porcelain | grep -q . && echo '-dirty' || true)"
RELEASE_TAG="${GIT_SHA}${DIRTY_FLAG}"
TARBALL="/tmp/nexiam-release-receipts/nexiam-release-${RELEASE_TAG}.tar.gz"
PHP_IMG="nexiam-production-php:${RELEASE_TAG}"
WEB_IMG="nexiam-production-web:${RELEASE_TAG}"
PHP_ID="$(docker image inspect --format '{{.Id}}' "${PHP_IMG}")"
WEB_ID="$(docker image inspect --format '{{.Id}}' "${WEB_IMG}")"

log "4/5 Deploying identical images (${RELEASE_TAG}) to OVH + On-Prem"
scp -o BatchMode=yes "${SYSTEM_DIR}/compose.production.yaml" "${OVH_SSH_HOST}:${OVH_CODE_DIR}/compose.production.yaml"
scp -o BatchMode=yes "${SYSTEM_DIR}/compose.production.cmi.yaml" "${OVH_SSH_HOST}:${OVH_CODE_DIR}/compose.production.cmi.yaml"
scp -o BatchMode=yes "${TARBALL}" "${OVH_SSH_HOST}:/tmp/nexiam-release-${RELEASE_TAG}.tar.gz"
DEPLOY_REMOTE="$(cat <<'REMOTE_EOF'
set -euo pipefail
RELEASE_TAG="$1"
OVH_ENV="$2"
PHP_ID="$3"
WEB_ID="$4"
OVH_CODE_DIR="$5"

docker load < "/tmp/nexiam-release-${RELEASE_TAG}.tar.gz"
rm -f "/tmp/nexiam-release-${RELEASE_TAG}.tar.gz"

cp "${OVH_ENV}" "${OVH_ENV}.pre-img.$(date +%Y%m%d%H%M%S)"
TMP="$(mktemp)"
cp "${OVH_ENV}" "${TMP}"
for pair in \
  "NEXIAM_PHP_IMAGE=${PHP_ID}" \
  "NEXIAM_EXPECTED_PHP_IMAGE_ID=${PHP_ID}" \
  "NEXIAM_WEB_IMAGE=${WEB_ID}" \
  "NEXIAM_EXPECTED_WEB_IMAGE_ID=${WEB_ID}"; do
  k="${pair%%=*}"
  grep -v -E "^${k}=" "${TMP}" > "${TMP}.next" || true
  mv "${TMP}.next" "${TMP}"
  printf '%s\n' "${pair}" >> "${TMP}"
done
chmod 0400 "${TMP}"
chown root:root "${TMP}"
mv "${TMP}" "${OVH_ENV}"

cd "${OVH_CODE_DIR}"
env NEXIAM_PRODUCTION_ENV_FILE="${OVH_ENV}" bash ./docker/production-preflight.sh cmi-up
OWNER_SECRET_FILE="$(dirname "${OVH_ENV}")/postgres-owner.secret"
PHP_CACHE_EXPORT='if [ -z "${TABPFN_REGRESSION_SIGNING_SECRET:-}" ] && [ -r /run/secrets/tabfm_regression_signing ]; then TABPFN_REGRESSION_SIGNING_SECRET="$(cat /run/secrets/tabfm_regression_signing)"; export TABPFN_REGRESSION_SIGNING_SECRET; fi'
if [[ -f "${OWNER_SECRET_FILE}" ]]; then
  docker exec nexiam-icat-production-php-fpm-1 php artisan config:clear >/dev/null
  docker exec \
    -e "DB_USERNAME=nexiam_owner" \
    -e "DB_PASSWORD=$(cat "${OWNER_SECRET_FILE}")" \
    nexiam-icat-production-php-fpm-1 php artisan migrate --force
  docker exec nexiam-icat-production-php-fpm-1 sh -ec "${PHP_CACHE_EXPORT} && php artisan config:cache >/dev/null"
else
  docker exec nexiam-icat-production-php-fpm-1 php artisan migrate --force
fi
docker exec nexiam-icat-production-php-fpm-1 php artisan db:seed --class=GroundZeroProductionSeeder --force
docker exec nexiam-icat-production-php-fpm-1 php artisan view:clear >/dev/null
docker exec nexiam-icat-production-php-fpm-1 sh -ec "${PHP_CACHE_EXPORT} && php artisan optimize"

for repo in nexiam-production-php nexiam-production-web; do
  docker images "${repo}" --format '{{.Tag}}' | grep -v '^<none>$' | awk 'NR > 2' | xargs -r -I{} docker rmi "${repo}:{}" >/dev/null 2>&1 || true
done
docker image prune -f >/dev/null 2>&1 || true
ls -1t "${OVH_ENV}.bak."* 2>/dev/null | awk 'NR > 5' | xargs -r rm -f || true
ls -1t "${OVH_ENV}.pre-img."* 2>/dev/null | awk 'NR > 5' | xargs -r rm -f || true
REMOTE_EOF
)"
ssh -o BatchMode=yes "${OVH_SSH_HOST}" "sudo bash -c $(printf '%q' "${DEPLOY_REMOTE}") _ $(printf '%q' "${RELEASE_TAG}") $(printf '%q' "${OVH_ENV_PATH}") $(printf '%q' "${PHP_ID}") $(printf '%q' "${WEB_ID}") $(printf '%q' "${OVH_CODE_DIR}")"

cd "${SYSTEM_DIR}"
export NEXIAM_ONPREM_ENV_FILE="${ONPREM_ENV_PATH}"
export NEXIAM_PHP_IMAGE="${PHP_IMG}"
export NEXIAM_WEB_IMAGE="${WEB_IMG}"
ONPREM_COMPOSE=(--env-file "${ONPREM_ENV_PATH}" -f compose.unified-onprem.yaml)
[[ -f compose.unified-onprem.demo-attach.yaml ]] && ONPREM_COMPOSE+=(-f compose.unified-onprem.demo-attach.yaml)
docker compose "${ONPREM_COMPOSE[@]}" up -d --remove-orphans php-fpm web queue scheduler
docker exec nexiam-unified-onprem-php-fpm-1 php artisan migrate --force
docker exec nexiam-unified-onprem-php-fpm-1 php artisan db:seed --class=GroundZeroProductionSeeder --force
docker exec nexiam-unified-onprem-php-fpm-1 php artisan view:clear >/dev/null
docker exec nexiam-unified-onprem-php-fpm-1 php artisan optimize
rm -f "${TARBALL}"

log "Pruning older local release artifacts (keeping latest 2 image releases, 5 receipts, and recent build cache)"
for repo in nexiam-production-php nexiam-production-web; do
    docker images "${repo}" --format '{{.Tag}}' | grep -v '^<none>$' | awk 'NR > 2' | xargs -r -I{} docker rmi "${repo}:{}" >/dev/null 2>&1 || true
done
docker image prune -f >/dev/null 2>&1 || true
docker builder prune --filter 'until=168h' -f >/dev/null 2>&1 || true
ls -1t "${ONPREM_ENV_PATH}.bak."* 2>/dev/null | awk 'NR > 5' | xargs -r rm -f || true
ls -1t /tmp/nexiam-release-receipts/release-*.json 2>/dev/null | awk 'NR > 5' | xargs -r rm -f || true

log "5/5 Verifying identical HTTP parity across OVH and On-Prem"
for url in "${OVH_URL}" "${ONPREM_URL}"; do
    code="$(curl -s -o /dev/null -w '%{http_code}' "${url}/apply")"
    [[ "${code}" == "200" ]] || fail "${url}/apply returned HTTP ${code}"
    printf 'OK %s (/apply -> HTTP %s)\n' "${url}" "${code}"
done

cat <<'DONE_MSG'

Phase 4 dual cutover finished cleanly. Remaining operator verification:
  1. Issue real MIS / Registrar / Testing / Guidance activation vouchers via Personnel Onboarding and verify Plunk email delivery.
  2. Open Setup -> AI Control Center -> Configure Provider & Model -> click Sync Official Rates & run a Xiam test chat.
  3. If Google OAuth was enabled for @ispsc.edu.ph accounts, verify config/ciam.php allowed_domains includes that domain.
  4. Verify Application Opening Alerts widget shows cleanly when intake window is closed, and Jitsi remains OFF.
DONE_MSG
