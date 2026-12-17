#!/usr/bin/env bash
set +x
set -euo pipefail
umask 077

system_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)"
source "$system_dir/bin/configure-live-provider-env.sh"

if [[ "${1:-}" == --help ]]; then
    printf '%s\n' 'Usage: bash system/configure-plunk-smtp.sh [existing-env-file]'
    printf '%s\n' 'Prompts for Plunk SMTP values, updates the environment file, and applies them to the matching live app and queue.'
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

host_default="$(default_value MAIL_HOST)"
[[ -n "$host_default" && "$host_default" != mailpit ]] || host_default='next-smtp.useplunk.com'
port_default="$(default_value MAIL_PORT)"
[[ -n "$port_default" && "$port_default" != 1025 ]] || port_default=2587
scheme_default="$(default_value MAIL_SCHEME)"
scheme_default="${scheme_default:-null}"
username_default="$(default_value MAIL_USERNAME)"
[[ -n "$username_default" && "$username_default" != null ]] || username_default=plunk
from_address_default="$(default_value MAIL_FROM_ADDRESS)"
[[ -n "$from_address_default" && "$from_address_default" != *example.com ]] || from_address_default='admissions@nexiam.dxtechph.online'
from_name_default="$(default_value MAIL_FROM_NAME)"
[[ -n "$from_name_default" && "$from_name_default" != '${APP_NAME}' ]] || from_name_default='ISPSC Tagudin Admissions | Powered by NEXIAM'

prompt_value host 'Plunk SMTP host' "$host_default"
prompt_value port 'Plunk SMTP port' "$port_default"
prompt_value scheme 'SMTP scheme (smtp, smtps, or null for automatic)' "$scheme_default"
prompt_value username 'Plunk SMTP username' "$username_default"
prompt_value from_address 'Sender email address' "$from_address_default"
prompt_value from_name 'Sender display name' "$from_name_default"
password=''
printf 'Plunk SMTP password / API key (input hidden): '
IFS= read -r -s password || true
printf '\n'

[[ "$host" =~ ^[A-Za-z0-9.-]+$ ]] || { printf '%s\n' 'SMTP host is invalid.' >&2; exit 1; }
[[ "$port" =~ ^[0-9]{1,5}$ ]] && (( 10#$port >= 1 && 10#$port <= 65535 )) || {
    printf '%s\n' 'SMTP port must be an integer from 1 to 65535.' >&2
    exit 1
}
[[ "$scheme" == smtp || "$scheme" == smtps || "$scheme" == null ]] || {
    printf '%s\n' 'SMTP scheme must be smtp, smtps, or null.' >&2
    exit 1
}
[[ -n "$username" && -n "$password" ]] || { printf '%s\n' 'SMTP username and password are required.' >&2; exit 1; }
[[ "$from_address" =~ ^[^[:space:]@]+@[^[:space:]@]+$ ]] || { printf '%s\n' 'Sender email address is invalid.' >&2; exit 1; }
[[ -n "$from_name" ]] || { printf '%s\n' 'Sender display name is required.' >&2; exit 1; }

nexiam_configure_live_provider_env "$system_dir" "$env_file" 'app queue' \
    MAIL_MAILER smtp \
    MAIL_HOST "$host" \
    MAIL_PORT "$port" \
    MAIL_SCHEME "$scheme" \
    MAIL_USERNAME "$username" \
    MAIL_PASSWORD "$password" \
    MAIL_FROM_ADDRESS "$from_address" \
    MAIL_FROM_NAME "$from_name" \
    NEXIAM_MAIL_MAILER smtp \
    NEXIAM_MAIL_HOST "$host" \
    NEXIAM_MAIL_PORT "$port" \
    NEXIAM_MAIL_SCHEME "$scheme" \
    NEXIAM_MAIL_USERNAME "$username" \
    NEXIAM_MAIL_PASSWORD "$password" \
    NEXIAM_MAIL_FROM_ADDRESS "$from_address" \
    NEXIAM_MAIL_FROM_NAME "$from_name"
