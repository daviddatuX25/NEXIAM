#!/usr/bin/env bash
set +x
set -euo pipefail
umask 077

system_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)"
source "$system_dir/bin/configure-live-provider-env.sh"

if [[ "${1:-}" == --help ]]; then
    printf '%s\n' 'Usage: bash system/configure-google-oauth.sh [existing-env-file]'
    printf '%s\n' 'Prompts for Google OAuth values, updates the environment file, and applies them to the matching live app.'
    exit 0
fi
[[ $# -le 1 ]] || { printf '%s\n' 'Expected at most one environment file argument.' >&2; exit 1; }

env_file="${1:-$system_dir/.env}"
nexiam_validate_env_target "$env_file"
env_file="$(cd -- "$(dirname -- "$env_file")" && pwd -P)/$(basename -- "$env_file")"

default_value() {
    local key="$1" value
    value="$(nexiam_env_value "$env_file" "$key" 2>/dev/null || true)"
    if [[ -z "$value" && "$env_file" != "$system_dir/.env" ]]; then
        value="$(nexiam_env_value "$system_dir/.env" "$key" 2>/dev/null || true)"
    fi
    printf '%s' "$value"
}

prompt_value() {
    local variable="$1" label="$2" default="$3" reply
    if [[ -n "$default" ]]; then
        read -r -p "$label [$default]: " reply || true
    else
        read -r -p "$label: " reply || true
    fi
    printf -v "$variable" '%s' "${reply:-$default}"
}

client_id_default="$(default_value GOOGLE_CLIENT_ID)"
nexiam_find_live_deployment "$system_dir" || exit 1
if [[ -n "$NEXIAM_LIVE_APP_URL" ]]; then
    callback_default="${NEXIAM_LIVE_APP_URL%/}/auth/google/callback"
else
    callback_default="$(default_value GOOGLE_REDIRECT_URI)"
    if [[ -z "$callback_default" ]]; then
        app_url_default="$(default_value APP_URL)"
        if [[ -n "$app_url_default" ]]; then
            callback_default="${app_url_default%/}/auth/google/callback"
        else
            callback_default='https://nexiam.dxtechph.online/auth/google/callback'
        fi
    fi
fi

prompt_value client_id 'Google OAuth client ID' "$client_id_default"
prompt_value callback 'Google OAuth callback URI' "$callback_default"
client_secret=''
printf 'Google OAuth client secret (input hidden): '
IFS= read -r -s client_secret || true
printf '\n'

[[ -n "$client_id" && -n "$client_secret" ]] || { printf '%s\n' 'Google OAuth client ID and secret are required.' >&2; exit 1; }
[[ "$callback" =~ ^https://[A-Za-z0-9.-]+(:[0-9]+)?/auth/google/callback$ ||
   "$callback" =~ ^http://(localhost|127\.0\.0\.1)(:[0-9]+)?/auth/google/callback$ ]] || {
    printf '%s\n' 'Use an HTTPS callback, or HTTP localhost/127.0.0.1, ending /auth/google/callback.' >&2
    exit 1
}

nexiam_configure_live_provider_env "$system_dir" "$env_file" app \
    GOOGLE_CLIENT_ID "$client_id" \
    GOOGLE_CLIENT_SECRET "$client_secret" \
    GOOGLE_REDIRECT_URI "$callback" \
    NEXIAM_GOOGLE_CLIENT_ID "$client_id" \
    NEXIAM_GOOGLE_CLIENT_SECRET "$client_secret" \
    NEXIAM_GOOGLE_REDIRECT_URI "$callback"
