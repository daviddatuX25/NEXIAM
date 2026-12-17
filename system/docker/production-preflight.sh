#!/usr/bin/env bash
set -euo pipefail

project_name=nexiam-icat-production
system_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P)"
compose_file="$system_dir/compose.production.yaml"
cmi_compose_file="$system_dir/compose.production.cmi.yaml"
: "${NEXIAM_PRODUCTION_ENV_FILE:?Export NEXIAM_PRODUCTION_ENV_FILE to the protected runtime env file}"
[[ -f "$NEXIAM_PRODUCTION_ENV_FILE" && ! -L "$NEXIAM_PRODUCTION_ENV_FILE" ]] || {
    printf '%s\n' 'Production env file must be a regular, non-symlink file.' >&2
    exit 2
}
env_file="$(realpath "$NEXIAM_PRODUCTION_ENV_FILE")"
case "$env_file" in
    "$system_dir"/*)
        printf '%s\n' 'Production env file must be outside the source tree.' >&2
        exit 2
        ;;
esac

operator_uid="$(id -u)"
check_parent_directory() {
    local directory="$1" allowed_owner="$2" owner mode mode_value
    owner="$(stat -c '%u' "$directory")"
    mode="$(stat -c '%a' "$directory")"
    [[ "$owner" == "$allowed_owner" || "$owner" == 0 ]] || return 1
    mode_value=$((8#$mode))
    (( (mode_value & 0022) == 0 ))
}
check_protected_env_file() {
    local path="$1" owner mode
    [[ -f "$path" && ! -L "$path" ]] || return 1
    owner="$(stat -c '%u' "$path")"
    mode="$(stat -c '%a' "$path")"
    [[ ("$owner" == "$operator_uid" || "$owner" == 0) && ("$mode" == 400 || "$mode" == 600) ]] || return 1
    check_parent_directory "$(dirname "$path")" "$operator_uid"
}
check_protected_env_file "$env_file" || {
    printf '%s\n' 'Production env file owner, mode, or parent-directory permissions are unsafe.' >&2
    exit 2
}

read_env_value() {
    local file="$1" key="$2" line
    while IFS= read -r line || [[ -n "$line" ]]; do
        case "$line" in
            "$key="*)
                printf '%s' "${line#*=}"
                return 0
                ;;
        esac
    done < "$file"
    return 1
}
read_production_value() {
    read_env_value "$env_file" "$1"
}

storage_volume_file="$(read_production_value NEXIAM_PRODUCTION_STORAGE_VOLUME || true)"
[[ -n "$storage_volume_file" ]] || {
    printf '%s\n' 'Owner-protected env file must name the exact production storage volume.' >&2
    exit 2
}
if [[ ${NEXIAM_PRODUCTION_STORAGE_VOLUME+x} && "$NEXIAM_PRODUCTION_STORAGE_VOLUME" != "$storage_volume_file" ]]; then
    printf '%s\n' 'Inherited storage-volume override conflicts with the protected runtime env file.' >&2
    exit 2
fi
export NEXIAM_PRODUCTION_STORAGE_VOLUME="$storage_volume_file"
cmi_file_value="$(read_production_value CMI_PREPARATION_ENABLED || true)"
cmi_file_value="${cmi_file_value:-false}"
[[ "$cmi_file_value" == true || "$cmi_file_value" == false ]] || {
    printf '%s\n' 'CMI_PREPARATION_ENABLED must be exactly true or false in the protected env file.' >&2
    exit 2
}
if [[ ${CMI_PREPARATION_ENABLED+x} && "$CMI_PREPARATION_ENABLED" != "$cmi_file_value" ]]; then
    printf '%s\n' 'Inherited CMI enablement conflicts with the protected runtime env file.' >&2
    exit 2
fi
export CMI_PREPARATION_ENABLED="$cmi_file_value"
catalog_management_file="$(read_production_value EDUCATION_CATALOG_MANAGEMENT_ENABLED || true)"
catalog_intake_file="$(read_production_value EDUCATION_CATALOG_INTAKE_ENABLED || true)"
for setting in catalog_management_file catalog_intake_file; do
    value="${!setting}"
    [[ "$value" == true || "$value" == false ]] || {
        printf '%s\n' 'Both education-catalog feature flags must be explicit true/false values in the protected env file.' >&2
        exit 2
    }
done
if [[ ${EDUCATION_CATALOG_MANAGEMENT_ENABLED+x} && "$EDUCATION_CATALOG_MANAGEMENT_ENABLED" != "$catalog_management_file" ]] || \
   [[ ${EDUCATION_CATALOG_INTAKE_ENABLED+x} && "$EDUCATION_CATALOG_INTAKE_ENABLED" != "$catalog_intake_file" ]]; then
    printf '%s\n' 'Inherited catalog feature flag conflicts with the protected runtime env file.' >&2
    exit 2
fi
export EDUCATION_CATALOG_MANAGEMENT_ENABLED="$catalog_management_file"
export EDUCATION_CATALOG_INTAKE_ENABLED="$catalog_intake_file"

[[ ! ${COMPOSE_PROJECT_NAME+x} || "$COMPOSE_PROJECT_NAME" == "$project_name" ]] || {
    printf '%s\n' 'Conflicting COMPOSE_PROJECT_NAME is not allowed.' >&2
    exit 2
}
project_from_file="$(read_production_value COMPOSE_PROJECT_NAME || true)"
[[ -z "$project_from_file" || "$project_from_file" == "$project_name" ]] || {
    printf '%s\n' 'Protected env file requests a conflicting Compose project name.' >&2
    exit 2
}
profiles_from_file="$(read_production_value COMPOSE_PROFILES || true)"
[[ -z "$profiles_from_file" && -z "${COMPOSE_PROFILES:-}" ]] || {
    printf '%s\n' 'Use the reviewed preflight operation rather than COMPOSE_PROFILES.' >&2
    exit 2
}
unset COMPOSE_PROFILES
export COMPOSE_PROJECT_NAME="$project_name"
export NEXIAM_PRODUCTION_ENV_FILE="$env_file"

ca_cert="$(read_production_value NEXIAM_POSTGRES_CA_FILE || true)"
expected_ca_sha256="$(read_production_value NEXIAM_POSTGRES_CA_SHA256 || true)"
[[ "$ca_cert" == /* && -f "$ca_cert" && ! -L "$ca_cert" && -n "$expected_ca_sha256" ]] || {
    printf '%s\n' 'A regular private PostgreSQL CA certificate and its owner-pinned SHA-256 identity are required.' >&2
    exit 2
}
ca_cert="$(realpath "$ca_cert")"
case "$ca_cert" in
    "$system_dir"/*)
        printf '%s\n' 'PostgreSQL CA certificate must be outside the source tree.' >&2
        exit 2
        ;;
esac
[[ "$expected_ca_sha256" =~ ^[[:xdigit:]]{64}$ ]] || {
    printf '%s\n' 'NEXIAM_POSTGRES_CA_SHA256 must be a 64-character certificate fingerprint.' >&2
    exit 2
}
expected_ca_sha256="${expected_ca_sha256,,}"
ca_fingerprint="$(openssl x509 -in "$ca_cert" -noout -fingerprint -sha256 2>/dev/null || true)"
ca_fingerprint="${ca_fingerprint#*=}"
ca_fingerprint="${ca_fingerprint//:/}"
ca_fingerprint="${ca_fingerprint,,}"
ca_constraints="$(openssl x509 -in "$ca_cert" -noout -ext basicConstraints 2>/dev/null || true)"
if [[ "$ca_fingerprint" != "$expected_ca_sha256" || "$ca_constraints" != *CA:TRUE* ]] || ! openssl x509 -in "$ca_cert" -checkend 0 -noout >/dev/null 2>&1; then
    printf '%s\n' 'PostgreSQL CA certificate is expired, not a CA, or differs from its owner-pinned fingerprint.' >&2
    exit 2
fi
export NEXIAM_POSTGRES_CA_FILE="$ca_cert"

php_image="$(read_production_value NEXIAM_PHP_IMAGE || true)"
web_image="$(read_production_value NEXIAM_WEB_IMAGE || true)"
php_expected_id="$(read_production_value NEXIAM_EXPECTED_PHP_IMAGE_ID || true)"
web_expected_id="$(read_production_value NEXIAM_EXPECTED_WEB_IMAGE_ID || true)"
if [[ ${NEXIAM_PHP_IMAGE+x} && "$NEXIAM_PHP_IMAGE" != "$php_image" ]] || [[ ${NEXIAM_WEB_IMAGE+x} && "$NEXIAM_WEB_IMAGE" != "$web_image" ]]; then
    printf '%s\n' 'Inherited image reference conflicts with the protected runtime env file.' >&2
    exit 2
fi
[[ "$php_expected_id" =~ ^sha256:[0-9a-f]{64}$ && "$web_expected_id" =~ ^sha256:[0-9a-f]{64}$ ]] || {
    printf '%s\n' 'Protected env file must pin the expected PHP and web image content IDs.' >&2
    exit 2
}
validate_local_image() {
    local reference="$1" expected_id="$2" resolved_id repo_digests
    if [[ "$reference" =~ ^sha256:[0-9a-f]{64}$ ]]; then
        [[ "$reference" == "$expected_id" ]] || return 1
    elif [[ "$reference" =~ ^[a-z0-9][a-z0-9./:_-]*@sha256:[0-9a-f]{64}$ ]]; then
        :
    else
        return 1
    fi
    resolved_id="$(docker image inspect --format '{{.Id}}' "$reference" 2>/dev/null)" || return 1
    [[ "$resolved_id" == "$expected_id" ]] || return 1
    if [[ "$reference" == *@sha256:* ]]; then
        repo_digests="$(docker image inspect --format '{{json .RepoDigests}}' "$reference" 2>/dev/null)" || return 1
        [[ "$repo_digests" == *"\"$reference\""* ]] || return 1
    fi
}
if ! validate_local_image "$php_image" "$php_expected_id"; then
    printf '%s\n' 'PHP image is absent, mutable, or does not match its protected reviewed content ID.' >&2
    exit 2
fi
if ! validate_local_image "$web_image" "$web_expected_id"; then
    printf '%s\n' 'Web image is absent, mutable, or does not match its protected reviewed content ID.' >&2
    exit 2
fi
export NEXIAM_PHP_IMAGE="$php_image" NEXIAM_WEB_IMAGE="$web_image"

compose_version="$(docker compose version --short 2>/dev/null || true)"
compose_version="${compose_version#v}"
[[ "$compose_version" =~ ^([0-9]+)\.([0-9]+)\.([0-9]+) ]] || {
    printf '%s\n' 'Docker Compose version could not be determined; Compose raw env-file format is required.' >&2
    exit 2
}
compose_major="${BASH_REMATCH[1]}"
compose_minor="${BASH_REMATCH[2]}"
(( compose_major > 2 || (compose_major == 2 && compose_minor >= 30) )) || {
    printf '%s\n' 'Docker Compose 2.30.0 or newer is required for raw env-file format.' >&2
    exit 2
}

(($# > 0)) || {
    printf '%s\n' 'Pass a supported Compose operation after preflight.' >&2
    exit 2
}
operation="$1"
case "$operation" in
    config)
        [[ $# == 2 && "$2" == --quiet ]] || {
            printf '%s\n' 'Only `config --quiet` is allowed; rendered Compose configuration can disclose secrets.' >&2
            exit 2
        }
        cmi_mode=false
        ;;
    cmi-config)
        [[ $# == 2 && "$2" == --quiet ]] || {
            printf '%s\n' 'Only `cmi-config --quiet` is allowed.' >&2
            exit 2
        }
        cmi_mode=true
        ;;
    up)
        [[ $# == 2 && "$2" == -d && "$cmi_file_value" == false && "$catalog_management_file" == true && "$catalog_intake_file" == true ]] || {
            printf '%s\n' 'Base up requires explicit catalog enablement after import readiness and CMI disabled; use cmi-up only for the approved regression worker.' >&2
            exit 2
        }
        cmi_mode=false
        ;;
    cmi-up)
        [[ $# == 1 && "$cmi_file_value" == true && "$catalog_management_file" == true && "$catalog_intake_file" == true ]] || {
            printf '%s\n' 'cmi-up requires explicit catalog enablement, import readiness, and CMI_PREPARATION_ENABLED=true.' >&2
            exit 2
        }
        cmi_mode=true
        ;;
    ps|stop)
        [[ $# == 1 && "$cmi_file_value" == false ]] || {
            printf '%s\n' 'Base Compose operation requires CMI disabled.' >&2
            exit 2
        }
        cmi_mode=false
        ;;
    cmi-ps|cmi-stop)
        [[ $# == 1 ]] || {
            printf '%s\n' 'Unexpected arguments for CMI Compose operation.' >&2
            exit 2
        }
        cmi_mode=true
        ;;
    *)
        printf '%s\n' 'Unsupported Compose operation.' >&2
        exit 2
        ;;
esac

if [[ "$cmi_mode" == true ]]; then
    cmi_enabled="$cmi_file_value"
    regression_enabled="$(read_production_value TABPFN_REGRESSION_EXECUTION_ENABLED || true)"
    signing_in_env="$(read_production_value TABPFN_REGRESSION_SIGNING_SECRET || true)"
    [[ -z "$signing_in_env" ]] || {
        printf '%s\n' 'Regression signing secret must be separate from the APP_KEY/DB runtime env file.' >&2
        exit 2
    }
    if [[ "$operation" == cmi-up || "$operation" == cmi-config ]]; then
        [[ "$cmi_enabled" == true && "$regression_enabled" == true ]] || {
            printf '%s\n' 'CMI provider activation requires both protected execution switches to be true.' >&2
            exit 2
        }
        provider_config_source="$(read_production_value NEXIAM_TABPFN_REGRESSION_ENV_FILE || true)"
        model_source="$(read_production_value NEXIAM_TABPFN_REGRESSION_MODEL_FILE || true)"
        signing_source="$(read_production_value NEXIAM_TABPFN_REGRESSION_SIGNING_SECRET_FILE || true)"
        [[ -n "$provider_config_source" && -n "$model_source" && -n "$signing_source" ]] || {
            printf '%s\n' 'CMI activation requires protected provider-config, model, and signing-secret paths.' >&2
            exit 2
        }
        if [[ ${NEXIAM_TABPFN_REGRESSION_ENV_FILE+x} && "$NEXIAM_TABPFN_REGRESSION_ENV_FILE" != "$provider_config_source" ]] || \
           [[ ${NEXIAM_TABPFN_REGRESSION_MODEL_FILE+x} && "$NEXIAM_TABPFN_REGRESSION_MODEL_FILE" != "$model_source" ]] || \
           [[ ${NEXIAM_TABPFN_REGRESSION_SIGNING_SECRET_FILE+x} && "$NEXIAM_TABPFN_REGRESSION_SIGNING_SECRET_FILE" != "$signing_source" ]]; then
            printf '%s\n' 'Inherited regression path override conflicts with the protected runtime env file.' >&2
            exit 2
        fi
        [[ "$provider_config_source" == /* && "$model_source" == /* && "$signing_source" == /* ]] || {
            printf '%s\n' 'Regression provider configuration, model, and signing-secret paths must be absolute.' >&2
            exit 2
        }
        [[ -f "$provider_config_source" && ! -L "$provider_config_source" && -f "$model_source" && ! -L "$model_source" && -f "$signing_source" && ! -L "$signing_source" ]] || {
            printf '%s\n' 'Regression configuration, checkpoint, or signing-secret file is absent or not a regular file.' >&2
            exit 2
        }
        cmi_env_file="$(realpath "$provider_config_source")"
        model_file="$(realpath "$model_source")"
        signing_file="$(realpath "$signing_source")"
        case "$cmi_env_file" in
            "$system_dir"/*)
                printf '%s\n' 'Regression provider env file must be outside the source tree.' >&2
                exit 2
                ;;
        esac
        case "$model_file:$signing_file" in
            *"$system_dir"/*)
                printf '%s\n' 'Regression checkpoint and signing secret must be outside the source tree.' >&2
                exit 2
                ;;
        esac
        check_protected_env_file "$cmi_env_file" || {
            printf '%s\n' 'Regression configuration env file owner, mode, or parent-directory permissions are unsafe.' >&2
            exit 2
        }


        model_owner="$(stat -c '%u' "$model_file" 2>/dev/null || true)"
        model_mode="$(stat -c '%a' "$model_file" 2>/dev/null || true)"
        model_parent="$(dirname "$model_file")"
        [[ -f "$model_file" && ! -L "$model_file" && "$model_owner" == 1000 && "$model_mode" == 600 ]] && check_parent_directory "$model_parent" 1000 || {
            printf '%s\n' 'Regression checkpoint must be a regular UID-1000 mode-0600 file in a protected parent directory.' >&2
            exit 2
        }
        model_sha="$(sha256sum "$model_file" | cut -d ' ' -f1)"
        [[ "$model_sha" == 311ce18d97e9533d8585eaadafe040fbdd8070533209ed8696641dadc97a7301 ]] || {
            printf '%s\n' 'Regression checkpoint content differs from the reviewed exact model identity.' >&2
            exit 2
        }

        secret_owner="$(stat -c '%u' "$signing_file" 2>/dev/null || true)"
        secret_mode="$(stat -c '%a' "$signing_file" 2>/dev/null || true)"
        secret_parent="$(dirname "$signing_file")"
        secret_bytes="$(stat -c '%s' "$signing_file" 2>/dev/null || true)"
        [[ -f "$signing_file" && ! -L "$signing_file" && "$secret_owner" == 1000 && "$secret_mode" == 600 && "$secret_bytes" =~ ^[0-9]+$ ]] && (( secret_bytes >= 32 && secret_bytes <= 4096 )) && check_parent_directory "$secret_parent" 1000 || {
            printf '%s\n' 'Regression signing secret must be a UID-1000 mode-0600 file of 32–4096 bytes in a protected parent.' >&2
            exit 2
        }

        for key in TABPFN_REGRESSION_EXECUTION_ENABLED TABPFN_REGRESSION_INPUT_CONTRACT_IDENTITY TABPFN_REGRESSION_TARGET_DEFINITION_IDENTITY TABPFN_REGRESSION_PROCESSING_PURPOSE TABPFN_REGRESSION_MAX_CONTEXT_ROWS TABPFN_REGRESSION_MAX_FEATURES TABPFN_REGRESSION_MAX_QUERIES; do
            app_value="$(read_production_value "$key" || true)"
            provider_value="$(read_env_value "$cmi_env_file" "$key" || true)"
            [[ -n "$app_value" && "$provider_value" == "$app_value" ]] || {
                printf '%s\n' 'Regression app/provider execution settings, identities, and limits must match in protected env files.' >&2
                exit 2
            }
        done
        [[ "$(read_production_value CMI_PREPARATION_ENABLED || true)" == true && "$(read_production_value TABPFN_REGRESSION_EXECUTION_ENABLED || true)" == true ]] || {
            printf '%s\n' 'CMI and genuine regression execution must both be explicitly enabled in the protected app env file.' >&2
            exit 2
        }
        target_identity="$(read_production_value TABPFN_REGRESSION_TARGET_DEFINITION_IDENTITY || true)"
        [[ "$target_identity" != decimal-target-definition-unresolved-v1 ]] || {
            printf '%s\n' 'Regression target definition remains unresolved; CMI provider activation is refused.' >&2
            exit 2
        }
        rows_limit="$(read_production_value TABPFN_REGRESSION_MAX_CONTEXT_ROWS || true)"
        features_limit="$(read_production_value TABPFN_REGRESSION_MAX_FEATURES || true)"
        queries_limit="$(read_production_value TABPFN_REGRESSION_MAX_QUERIES || true)"
        [[ "$rows_limit" =~ ^[1-9][0-9]*$ && "$features_limit" =~ ^[1-9][0-9]*$ && "$queries_limit" =~ ^[1-9][0-9]*$ ]] || {
            printf '%s\n' 'Regression limits must be positive bounded integers.' >&2
            exit 2
        }
        (( rows_limit <= 100000 && features_limit <= 512 && queries_limit <= 100000 )) || {
            printf '%s\n' 'Regression limits exceed the worker wire-contract bounds.' >&2
            exit 2
        }
        for key in TABPFN_REGRESSION_SIGNING_SECRET APP_KEY APP_KEY_FILE DB_URL DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD; do
            [[ -z "$(read_env_value "$cmi_env_file" "$key" || true)" ]] || {
                printf '%s\n' 'Regression provider env file must not contain signing or application/database credentials.' >&2
                exit 2
            }
        done
        source_sha="$(sha256sum "$system_dir/docker/tabfm/regression_worker.py" | cut -d ' ' -f1)"
        [[ "$source_sha" == 705c400b2dd2f4cbdef4e7d16d58b045d6e0b5754d323f2f8879daba793e2ab4 ]] || {
            printf '%s\n' 'Regression worker source differs from the reviewed exact source identity.' >&2
            exit 2
        }
        regression_image=sha256:0fb9668454e0f0c15a5d931ef7a5f256a9ceddda78cad006d495f007c8d38857
        regression_image_id="$(docker image inspect --format '{{.Id}}' "$regression_image" 2>/dev/null || true)"
        [[ "$regression_image_id" == "$regression_image" ]] || {
            printf '%s\n' 'Reviewed regression provider image is absent or has a different content identity.' >&2
            exit 2
        }
        if ! docker run --rm --network none --read-only --user 1000:1000 \
            --mount "type=bind,source=$model_file,target=/run/models/tabpfn-regression.ckpt,readonly" \
            --mount "type=bind,source=$signing_file,target=/run/secrets/tabfm_regression_signing,readonly" \
            --entrypoint sh "$regression_image" -ec \
            'test -r /run/models/tabpfn-regression.ckpt && test -r /run/secrets/tabfm_regression_signing' \
            >/dev/null 2>&1; then
            printf '%s\n' 'Regression UID 1000 cannot read the exact read-only model and signing-secret mounts.' >&2
            exit 2
        fi
        export NEXIAM_TABPFN_REGRESSION_ENV_FILE="$cmi_env_file"
        export NEXIAM_TABPFN_REGRESSION_MODEL_FILE="$model_file"
        export NEXIAM_TABPFN_REGRESSION_SIGNING_SECRET_FILE="$signing_file"
    fi
fi


compose_args=(--project-name "$project_name" --env-file "$env_file" -f "$compose_file")
if [[ "$cmi_mode" == true ]]; then
    compose_args+=(-f "$cmi_compose_file")
fi
if ! docker compose "${compose_args[@]}" config --quiet >/dev/null 2>&1; then
    printf '%s\n' 'Compose preflight failed; details suppressed to protect runtime secrets.' >&2
    exit 2
fi

starting=false
if [[ "$operation" == up || "$operation" == cmi-up ]]; then
    starting=true
fi
if [[ "$starting" == true ]]; then
    storage_volume="$storage_volume_file"
    storage_identity="$(read_production_value NEXIAM_PRODUCTION_STORAGE_ID || true)"
    expected_storage_driver="$(read_production_value NEXIAM_EXPECTED_STORAGE_DRIVER || true)"
    expected_storage_mountpoint="$(read_production_value NEXIAM_EXPECTED_STORAGE_MOUNTPOINT || true)"
    expected_host="$(read_production_value NEXIAM_EXPECTED_DB_HOST || true)"
    expected_port="$(read_production_value NEXIAM_EXPECTED_DB_PORT || true)"
    expected_database="$(read_production_value NEXIAM_EXPECTED_DB_NAME || true)"
    expected_role="$(read_production_value NEXIAM_EXPECTED_DB_ROLE || true)"
    expected_address="$(read_production_value NEXIAM_EXPECTED_DB_ADDRESS || true)"
    expected_network_id="$(read_production_value NEXIAM_PRODUCTION_DB_NETWORK_ID || true)"
    [[ -n "$storage_volume" && -n "$storage_identity" && -n "$expected_storage_driver" && -n "$expected_storage_mountpoint" && "$expected_host" == production-postgres && "$expected_port" == 5432 && -n "$expected_database" && -n "$expected_role" && -n "$expected_address" && -n "$expected_network_id" ]] || {
        printf '%s\n' 'Preflight requires owner-recorded exact storage identity/source and PostgreSQL host, port, address, database, role, and network identity.' >&2
        exit 2
    }
    volume_identity="$(docker volume inspect --format '{{ index .Labels "org.nexiam.production.storage-id" }}' "$storage_volume" 2>/dev/null || true)"
    volume_source="$(docker volume inspect --format '{{.Driver}}|{{.Mountpoint}}' "$storage_volume" 2>/dev/null || true)"
    [[ -n "$volume_identity" && "$volume_identity" == "$storage_identity" && "$volume_source" == "$expected_storage_driver|$expected_storage_mountpoint" ]] || {
        printf '%s\n' 'Storage volume is absent, foreign, or its source differs from the owner-approved identity.' >&2
        exit 2
    }
    network_info="$(docker network inspect --format '{{.Name}}|{{.Driver}}|{{.Internal}}|{{index .Labels "org.nexiam.production.db-network-id"}}' nexiam-icat-production-db-private 2>/dev/null || true)"
    [[ "$network_info" == "nexiam-icat-production-db-private|bridge|true|$expected_network_id" ]] || {
        printf '%s\n' 'Production PostgreSQL network is absent or fails its owner-controlled internal-network identity check.' >&2
        exit 2
    }
    if ! docker run --rm --network none --read-only --user 1000:1000 \
        --mount "type=bind,source=$ca_cert,target=/run/secrets/postgres_ca.crt,readonly" \
        --entrypoint sh "$php_image" -ec 'test -r /run/secrets/postgres_ca.crt' \
        >/dev/null 2>&1; then
        printf '%s\n' 'PHP runtime user 1000 cannot read the mounted PostgreSQL CA certificate.' >&2
        exit 2
    fi
    if ! docker run --rm --network none --read-only --user 1000:1000 \
        --mount "type=volume,source=$storage_volume,target=/var/www/html/storage" \
        --entrypoint sh "$php_image" -ec \
        'for dir in app app/public framework/cache framework/sessions framework/views logs; do test -d "/var/www/html/storage/$dir" && test -w "/var/www/html/storage/$dir" || exit 1; done' \
        >/dev/null 2>&1; then
        printf '%s\n' 'Approved storage volume lacks required UID-1000 writable app directories.' >&2
        exit 2
    fi

    db_guard=$(cat <<'PHP'
$host = getenv('DB_HOST') ?: '';
$port = getenv('DB_PORT') ?: '';
$name = getenv('DB_DATABASE') ?: '';
$role = getenv('DB_USERNAME') ?: '';
$expected = [getenv('NEXIAM_EXPECTED_DB_HOST'), getenv('NEXIAM_EXPECTED_DB_PORT'), getenv('NEXIAM_EXPECTED_DB_NAME'), getenv('NEXIAM_EXPECTED_DB_ROLE')];
if (getenv('DB_URL') !== '' || [$host, $port, $name, $role] !== $expected || getenv('DB_CONNECTION') !== 'pgsql' || getenv('DB_SSLMODE') !== 'verify-full' || getenv('PGSSLMODE') !== 'verify-full' || getenv('PGSSLROOTCERT') !== '/run/secrets/postgres_ca.crt') { exit(10); }
try {
    $pdo = new PDO("pgsql:host={$host};port={$port};dbname={$name};sslmode=verify-full;sslrootcert=/run/secrets/postgres_ca.crt", $role, getenv('DB_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
    $sql = <<<'SQL'
WITH RECURSIVE login_role AS (
    SELECT oid FROM pg_roles WHERE rolname = current_user
), memberships(roleid) AS (
    SELECT m.roleid FROM pg_auth_members m JOIN login_role l ON m.member = l.oid
    UNION
    SELECT m.roleid FROM pg_auth_members m JOIN memberships parent ON m.member = parent.roleid
)
SELECT current_database() AS db_name,
       current_user AS role_name,
       host(inet_server_addr()) AS server_address,
       inet_server_port() AS server_port,
       (SELECT ssl FROM pg_stat_ssl WHERE pid = pg_backend_pid()) AS ssl,
       EXISTS (
           SELECT 1 FROM pg_roles r
           WHERE r.oid IN (SELECT oid FROM login_role UNION SELECT roleid FROM memberships)
             AND (r.rolsuper OR r.rolcreatedb OR r.rolcreaterole OR r.rolreplication OR r.rolbypassrls)
       ) AS privileged_membership,
       EXISTS (
           SELECT 1 FROM pg_database d CROSS JOIN login_role l
           WHERE d.datname = current_database()
             AND (d.datdba = l.oid OR d.datdba IN (SELECT roleid FROM memberships))
       ) AS database_owner,
       has_database_privilege(current_user, current_database(), 'CREATE') AS database_create,
       EXISTS (
           SELECT 1 FROM pg_namespace n CROSS JOIN login_role l
           WHERE n.nspname !~ '^pg_' AND n.nspname <> 'information_schema'
             AND (
                 has_schema_privilege(current_user, n.oid, 'CREATE')
                 OR n.nspowner = l.oid
                 OR n.nspowner IN (SELECT roleid FROM memberships)
             )
       ) AS schema_create_or_owner
FROM pg_roles
WHERE rolname = current_user
SQL;
    $row = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC);
    if (!$row || $row['db_name'] !== getenv('NEXIAM_EXPECTED_DB_NAME') || $row['role_name'] !== getenv('NEXIAM_EXPECTED_DB_ROLE') || $row['server_address'] !== getenv('NEXIAM_EXPECTED_DB_ADDRESS') || (string) $row['server_port'] !== getenv('NEXIAM_EXPECTED_DB_PORT')) { exit(11); }
    if (!in_array($row['ssl'], [true, 1, '1', 't'], true)) { exit(12); }
    foreach (['privileged_membership', 'database_owner', 'database_create', 'schema_create_or_owner'] as $flag) {
        if (!in_array($row[$flag], [false, 0, '0', 'f'], true)) { exit(13); }
    }
} catch (Throwable) { exit(14); }
PHP
)
    set +e
    docker run --rm --network nexiam-icat-production-db-private --read-only --user 1000:1000 \
        --cap-drop ALL --security-opt no-new-privileges --tmpfs /tmp:size=16m,noexec,nosuid \
        --mount "type=bind,source=$ca_cert,target=/run/secrets/postgres_ca.crt,readonly" \
        --env-file "$env_file" -e DB_URL= -e DB_CONNECTION=pgsql \
        -e DB_HOST=production-postgres -e DB_PORT=5432 \
        -e DB_SSLMODE=verify-full -e PGSSLMODE=verify-full -e PGSSLROOTCERT=/run/secrets/postgres_ca.crt \
        --entrypoint php "$php_image" -r "$db_guard" >/dev/null 2>&1
    db_status=$?
    set -e
    case "$db_status" in
        0) ;;
        10) printf '%s\n' 'Database connection settings differ from the approved target tuple.' >&2 ;;
        11) printf '%s\n' 'Connected PostgreSQL endpoint/database/login differs from the approved target.' >&2 ;;
        12) printf '%s\n' 'PostgreSQL connection is not encrypted.' >&2 ;;
        13) printf '%s\n' 'Runtime role is privileged, owns the database/schema, or can CREATE there.' >&2 ;;
        14) printf '%s\n' 'PostgreSQL connection or verify-full CA/SAN validation failed; check the private CA, production-postgres SAN, network, and role grants.' >&2 ;;
        *) printf '%s\n' 'PostgreSQL identity/privilege preflight failed; details suppressed.' >&2 ;;
    esac
    [[ "$db_status" == 0 ]] || exit 2
fi

case "$operation" in
    config|cmi-config)
        exec docker compose "${compose_args[@]}" config --quiet
        ;;
    up|cmi-up)
        exec docker compose "${compose_args[@]}" up -d
        ;;
    ps|cmi-ps)
        exec docker compose "${compose_args[@]}" ps
        ;;
    stop|cmi-stop)
        exec docker compose "${compose_args[@]}" stop
        ;;
esac
