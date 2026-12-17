#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

readonly SYSTEM_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd -P)"
readonly COMPOSE_FILE="$SYSTEM_DIR/compose.document-demo.yaml"
readonly SOURCE_APP="${DOCUMENT_DEMO_SOURCE_APP_CONTAINER:-nexiam-system-https-test-app-1}"
readonly SOURCE_PG="${DOCUMENT_DEMO_SOURCE_PG_CONTAINER:-nexiam-system-postgres-1}"
readonly SOURCE_DB='nexiam_public_ispsc_20261016'
readonly TARGET_DB='document_submission_demo'

usage() {
    cat <<'USAGE'
  DOCUMENT_DEMO_START_AUTHORIZED=true DOCUMENT_DEMO_PROJECT_NAME=nexiam-document-demo-recovery-<unique> bin/document-demo-ops.sh start-recovery <protected-snapshot-directory>
  DOCUMENT_DEMO_PROJECT_NAME=nexiam-document-demo-recovery-<unique> bin/document-demo-ops.sh restore <protected-snapshot-directory>
  DOCUMENT_DEMO_PROJECT_NAME=nexiam-document-demo-recovery-<unique> bin/document-demo-ops.sh readback
  bin/document-demo-ops.sh preflight
  DOCUMENT_DEMO_START_AUTHORIZED=true bin/document-demo-ops.sh start-infrastructure
  bin/document-demo-ops.sh backup <new-protected-snapshot-directory>
  bin/document-demo-ops.sh backup-demo <new-protected-snapshot-directory>
  bin/document-demo-ops.sh restore <protected-snapshot-directory>
  DOCUMENT_DEMO_START_AUTHORIZED=true bin/document-demo-ops.sh start-app
  DOCUMENT_DEMO_START_AUTHORIZED=true bin/document-demo-ops.sh start-workers
  DOCUMENT_DEMO_START_AUTHORIZED=true bin/document-demo-ops.sh serve-origin
Required environment: DOCUMENT_DEMO_ENV_FILE. Protected envfile supplies
DOCUMENT_DEMO_SOURCE_DIR, DOCUMENT_DEMO_VENDOR_DIR, DOCUMENT_DEMO_BUILD_DIR,
DOCUMENT_DEMO_BACKUP_DIR, DOCUMENT_DEMO_BUILD_MANIFEST_SHA256, DOCUMENT_DEMO_APP_IMAGE,
DOCUMENT_DEMO_APP_URL, DOCUMENT_DEMO_SECURE_COOKIE, and
NEXIAM_TEST_TRUSTED_PROXIES. Optional DOCUMENT_DEMO_PROJECT_NAME is limited
to nexiam-document-demo or a unique nexiam-document-demo-recovery-* prefix;
volume and network names derive from it and cannot be independently set.
HTTP port defaults to 18882 for stage; use 18002 only for final. Set source
or demo write-quiesced flags only during parent-authorized paired snapshots.
Protected envfile also contains APP_KEY and source/target DB credentials.
Never commit the envfile or print secrets. No snapshot pruning is performed.
USAGE
}

fail() { printf 'document-demo: %s\n' "$*" >&2; exit 1; }

need_env() {
    [[ -n "${!1:-}" ]] || fail "required environment variable $1 is unset"
}

read_protected_value() {
    local wanted="$1" line value
    [[ -r "$DOCUMENT_DEMO_ENV_FILE" ]] || fail 'protected envfile is not readable'
    while IFS= read -r line || [[ -n "$line" ]]; do
        [[ "$line" == "$wanted="* ]] || continue
        value="${line#*=}"
        if [[ "$value" == \"*\" && "$value" == *\" ]]; then value="${value:1:${#value}-2}"; fi
        if [[ "$value" == \'*\' && "$value" == *\' ]]; then value="${value:1:${#value}-2}"; fi
        printf '%s' "$value"
        return 0
    done < "$DOCUMENT_DEMO_ENV_FILE"
    return 1
}

load_contract() {
    need_env DOCUMENT_DEMO_ENV_FILE
    local name value
    for name in DOCUMENT_DEMO_SOURCE_DIR DOCUMENT_DEMO_VENDOR_DIR DOCUMENT_DEMO_BUILD_DIR DOCUMENT_DEMO_BACKUP_DIR DOCUMENT_DEMO_APP_URL DOCUMENT_DEMO_SECURE_COOKIE DOCUMENT_DEMO_BUILD_MANIFEST_SHA256 DOCUMENT_DEMO_HTTP_PORT DOCUMENT_DEMO_APP_ENV DOCUMENT_DEMO_SIGNATURE_BUDGET_BYTES DOCUMENT_DEMO_PROJECT_NAME; do
        if [[ -z "${!name:-}" ]]; then
            value="$(read_protected_value "$name")" || { [[ "$name" == DOCUMENT_DEMO_HTTP_PORT || "$name" == DOCUMENT_DEMO_APP_ENV || "$name" == DOCUMENT_DEMO_SIGNATURE_BUDGET_BYTES || "$name" == DOCUMENT_DEMO_PROJECT_NAME ]] || fail "$name missing from protected envfile"; }
            if [[ -n "$value" ]]; then
                printf -v "$name" '%s' "$value"
                export "$name"
            fi
        fi
    done
    DOCUMENT_DEMO_PROJECT_NAME="${DOCUMENT_DEMO_PROJECT_NAME:-nexiam-document-demo}"
    [[ "$DOCUMENT_DEMO_PROJECT_NAME" == nexiam-document-demo || "$DOCUMENT_DEMO_PROJECT_NAME" =~ ^nexiam-document-demo-recovery-[a-z0-9][a-z0-9-]{0,23}$ ]] || fail 'project name must be nexiam-document-demo or a unique nexiam-document-demo-recovery-* name'
    export DOCUMENT_DEMO_PROJECT_NAME
    for name in DOCUMENT_DEMO_APP_STORAGE_VOLUME DOCUMENT_DEMO_POSTGRES_VOLUME DOCUMENT_DEMO_SIGNATURES_VOLUME DOCUMENT_DEMO_PRIVATE_NETWORK DOCUMENT_DEMO_EGRESS_NETWORK; do
        if [[ -n "${!name:-}" ]] || read_protected_value "$name" >/dev/null; then
            fail "$name overrides are prohibited; resource names derive from the validated project"
        fi
    done
    [[ -f "$COMPOSE_FILE" ]] || fail "compose file missing: $COMPOSE_FILE"
    [[ -r "$DOCUMENT_DEMO_ENV_FILE" ]] || fail 'protected envfile is not readable'
    [[ "$(stat -c '%a' "$DOCUMENT_DEMO_ENV_FILE")" == 600 || "$(stat -c '%a' "$DOCUMENT_DEMO_ENV_FILE")" == 400 ]] || fail 'protected envfile mode must be 0400 or 0600'
    [[ -d "$DOCUMENT_DEMO_SOURCE_DIR" && -d "$DOCUMENT_DEMO_VENDOR_DIR" && -d "$DOCUMENT_DEMO_BUILD_DIR" && -d "$DOCUMENT_DEMO_BACKUP_DIR" ]] || fail 'source/vendor/build/backup directories are absent'
    [[ "$(realpath -e -- "$DOCUMENT_DEMO_SOURCE_DIR")" != "$(realpath -e -- "$SYSTEM_DIR")" ]] || fail 'source must be an immutable snapshot, not the mutable system checkout'
    [[ "$(realpath -e -- "$DOCUMENT_DEMO_SOURCE_DIR")" != *'/storage/app/nexiam-public-build'* ]] || fail 'source directory cannot be the build mount'
    [[ -f "$DOCUMENT_DEMO_BUILD_DIR/manifest.json" ]] || fail 'build manifest is absent'
    [[ "$(sha256sum "$DOCUMENT_DEMO_BUILD_DIR/manifest.json" | cut -d ' ' -f 1)" == "$DOCUMENT_DEMO_BUILD_MANIFEST_SHA256" ]] || fail 'build manifest checksum does not match verified value'
    [[ "$(stat -c '%a' "$DOCUMENT_DEMO_BACKUP_DIR")" == 700 || "$(stat -c '%a' "$DOCUMENT_DEMO_BACKUP_DIR")" == 750 ]] || fail 'backup directory must be mode 0700 or 0750'
    [[ "${DOCUMENT_DEMO_HTTP_PORT:-18882}" =~ ^[0-9]+$ ]] || fail 'HTTP port must be numeric'
    [[ "${DOCUMENT_DEMO_HTTP_PORT:-18882}" -ge 1024 && "${DOCUMENT_DEMO_HTTP_PORT:-18882}" -le 65535 ]] || fail 'HTTP port is outside 1024..65535'
    [[ "$DOCUMENT_DEMO_SECURE_COOKIE" == true || "$DOCUMENT_DEMO_SECURE_COOKIE" == false ]] || fail 'secure-cookie override must be true or false'
    APP_KEY_VALUE="$(read_protected_value APP_KEY)" || fail 'APP_KEY missing from protected envfile'
    [[ -n "$APP_KEY_VALUE" && "$APP_KEY_VALUE" != 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=' ]] || fail 'real source APP_KEY is missing or synthetic placeholder was supplied'
    DB_PASSWORD_VALUE="$(read_protected_value DOCUMENT_DEMO_DB_PASSWORD)" || fail 'target DB password missing from protected envfile'
    SOURCE_DB_USER="$(read_protected_value DOCUMENT_DEMO_SOURCE_DB_USER)" || fail 'source DB user missing from protected envfile'
    SOURCE_DB_PASSWORD="$(read_protected_value DOCUMENT_DEMO_SOURCE_DB_PASSWORD)" || fail 'source DB password missing from protected envfile'
    [[ -n "$DB_PASSWORD_VALUE" && -n "$SOURCE_DB_USER" && -n "$SOURCE_DB_PASSWORD" ]] || fail 'protected database credentials must be non-empty'
    KEY_FINGERPRINT="$(printf '%s' "$APP_KEY_VALUE" | sha256sum | cut -d ' ' -f 1)"
    export APP_KEY="$APP_KEY_VALUE" DOCUMENT_DEMO_DB_PASSWORD="$DB_PASSWORD_VALUE"
    DOCUMENT_DEMO_APP_IMAGE="$(read_protected_value DOCUMENT_DEMO_APP_IMAGE)" || fail 'validated application image ID missing from protected envfile'
    [[ "$DOCUMENT_DEMO_APP_IMAGE" =~ ^sha256:[a-f0-9]{64}$ ]] || fail 'application image must be an exact validated local image ID'
    export DOCUMENT_DEMO_APP_IMAGE
    unset APP_KEY_VALUE
}
pg_command() {
    local container="$1" password="$2"
    shift 2
    printf '%s\n' "$password" | docker exec -i "$container" sh -c 'IFS= read -r PGPASSWORD; export PGPASSWORD; command="$1"; shift; exec "$command" "$@"' sh "$@"
}



compose() {
    docker compose --project-name "${DOCUMENT_DEMO_PROJECT_NAME:-nexiam-document-demo}" --env-file "$DOCUMENT_DEMO_ENV_FILE" -f "$COMPOSE_FILE" "$@"
}
restore_exec() {
    compose --profile document-restore run --rm -T --no-deps --entrypoint sh document-restore "$@"
}

paths_overlap() {
    local first="$1" second="$2"
    [[ "$first" == "$second" || "$first" == "$second/"* || "$second" == "$first/"* ]]
}

check_target_volume_identity() {
    local project="$DOCUMENT_DEMO_PROJECT_NAME" name logical project_label logical_label mountpoint source_volume bind_path canonical_bind volume_name volume_fs volume_blocks volume_used volume_available volume_percent volume_mount
    local names=(
        "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_postgres_data"
        "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_app_storage"
        "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_clamav_signatures"
    )
    local logicals=(document_demo_postgres_data document_demo_app_storage document_demo_clamav_signatures)
    for index in 0 1 2; do
        name="${names[$index]}"
        logical="${logicals[$index]}"
        if docker volume inspect "$name" >/dev/null 2>&1; then
            project_label="$(docker volume inspect --format '{{index .Labels "com.docker.compose.project"}}' "$name")"
            logical_label="$(docker volume inspect --format '{{index .Labels "com.docker.compose.volume"}}' "$name")"
            [[ "$project_label" == "$project" && "$logical_label" == "$logical" ]] || fail "refusing existing volume $name with unexpected Compose labels"
            [[ "$(docker volume inspect --format '{{.Driver}}' "$name")" == local ]] || fail "refusing non-local volume driver for $name"
            case "$(docker volume inspect --format '{{json .Options}}' "$name")" in
                null|'{}') ;;
                *) fail "refusing custom volume options for $name" ;;
            esac
            mountpoint="$(docker volume inspect --format '{{.Mountpoint}}' "$name")"
            [[ "$mountpoint" == "$docker_root/volumes/$name/_data" ]] || fail "refusing unexpected volume mountpoint for $name"
            read -r volume_fs volume_blocks volume_used volume_available volume_percent volume_mount < <(docker run --rm --network none --read-only --cap-drop ALL --security-opt no-new-privileges:true --mount "type=volume,src=$name,dst=/document-demo-volume,readonly,volume-nocopy" --entrypoint df "$DOCUMENT_DEMO_APP_IMAGE" -P -B1 /document-demo-volume | tail -n 1)
            [[ "$volume_fs" == "$docker_fs" ]] || fail "volume $name is on an unbudgeted filesystem $volume_fs, not Docker filesystem $docker_fs"
            printf 'verified persistent volume: %s (%s) filesystem=%s free_bytes=%s\n' "$name" "$mountpoint" "$volume_fs" "$volume_available"
        else
            printf 'persistent volume absent under validated project: %s\n' "$name"
        fi
    done
    if docker inspect "$SOURCE_APP" "$SOURCE_PG" >/dev/null 2>&1; then
        while IFS= read -r source_volume; do
            [[ -n "$source_volume" ]] || continue
            for name in "${names[@]}"; do
                [[ "$name" != "$source_volume" ]] || fail "target volume aliases protected source volume $source_volume"
            done
        done < <(docker inspect --format '{{range .Mounts}}{{if eq .Type "volume"}}{{.Name}}{{"\n"}}{{end}}{{end}}' "$SOURCE_APP" "$SOURCE_PG")
    fi
    for bind_path in "$DOCUMENT_DEMO_SOURCE_DIR" "$DOCUMENT_DEMO_VENDOR_DIR" "$DOCUMENT_DEMO_BUILD_DIR" "$DOCUMENT_DEMO_BACKUP_DIR"; do
        canonical_bind="$(realpath -e -- "$bind_path")" || fail "cannot canonicalize bind path $bind_path"
        while IFS= read -r volume_name; do
            [[ -n "$volume_name" ]] || continue
            mountpoint="$(docker volume inspect --format '{{.Mountpoint}}' "$volume_name")" || fail "cannot inspect volume mountpoint $volume_name"
            paths_overlap "$canonical_bind" "$mountpoint" && fail "bind/backup path $canonical_bind collides with Docker volume mountpoint $mountpoint"
        done < <(docker volume ls --quiet)
    done
    local network_name network_label network_project network_internal
    for network_name in "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_private" "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_egress"; do
        if docker network inspect "$network_name" >/dev/null 2>&1; then
            network_project="$(docker network inspect --format '{{index .Labels "com.docker.compose.project"}}' "$network_name")"
            network_label="$(docker network inspect --format '{{index .Labels "com.docker.compose.network"}}' "$network_name")"
            [[ "$network_project" == "$project" ]] || fail "refusing existing network $network_name with unexpected Compose project label"
            if [[ "$network_name" == "${project}_document_demo_private" ]]; then
                [[ "$network_label" == document_demo_private ]] || fail "refusing unexpected private network alias $network_name"
                network_internal="$(docker network inspect --format '{{.Internal}}' "$network_name")"
                [[ "$network_internal" == true ]] || fail 'private document network is not marked internal'
            else
                [[ "$network_label" == document_demo_egress ]] || fail "refusing unexpected egress network alias $network_name"
            fi
        fi
    done
}

preflight() {
    load_contract
    printf 'source app container: %s\nsource postgres container: %s\nsource database: %s\ntarget database: %s\nkey fingerprint: %s\n' "$SOURCE_APP" "$SOURCE_PG" "$SOURCE_DB" "$TARGET_DB" "$KEY_FINGERPRINT"
    docker inspect "$SOURCE_APP" "$SOURCE_PG" >/dev/null || fail 'expected source containers are not both present'
    local source_key_fingerprint
    source_key_fingerprint="$(docker exec "$SOURCE_APP" php -r 'echo hash("sha256", getenv("APP_KEY") ?: ""), PHP_EOL;')" || fail 'could not fingerprint source APP_KEY'
    [[ "$source_key_fingerprint" == "$KEY_FINGERPRINT" ]] || fail 'protected APP_KEY fingerprint does not match source runtime key'
    source_image="$(docker inspect --format '{{.Config.Image}}' "$SOURCE_APP")"
    [[ "$source_image" == 'nexiam-system-app' || "$source_image" == 'nexiam-system-app:latest' || "$source_image" == 'sha256:84707c1d3d1afa8e6d35eb2de2d3a50dfff2da277d514f18cbb3e462e7329579' ]] || fail "unexpected source application image: $source_image"
    docker exec "$SOURCE_APP" sh -c 'test -d /var/www/html/storage/app && test -r /var/www/html/storage/app' || fail 'source storage/app is not readable'
    printf '\nTarget Compose interpolation validation (read-only):\n'
    compose config --quiet
    printf '\nExisting target volume identities (read-only):\n'
    local docker_root docker_fs docker_blocks docker_used docker_available docker_percent docker_mount
    docker_root="$(docker info --format '{{.DockerRootDir}}')" || fail 'cannot inspect Docker root directory'
    read -r docker_fs docker_blocks docker_used docker_available docker_percent docker_mount < <(df -P -B1 "$docker_root" | tail -n 1)
    check_target_volume_identity
    printf '\nDocker and backup filesystem measurements:\n'
    local storage_bytes database_bytes signatures_budget docker_root docker_fs docker_blocks docker_used docker_available docker_percent docker_mount backup_fs backup_blocks backup_used backup_available backup_percent backup_mount mem_available_kib mem_available_bytes required_docker required_backup required_combined
    storage_bytes="$(docker exec "$SOURCE_APP" du -sb /var/www/html/storage/app | cut -f 1)"
    database_bytes="$(pg_command "$SOURCE_PG" "$SOURCE_DB_PASSWORD" psql -U "$SOURCE_DB_USER" -d "$SOURCE_DB" -Atqc "SELECT pg_database_size(current_database())")"
    signatures_budget="${DOCUMENT_DEMO_SIGNATURE_BUDGET_BYTES:-1073741824}"
    docker_root="$(docker info --format '{{.DockerRootDir}}')" || fail 'cannot inspect Docker root directory'
    read -r docker_fs docker_blocks docker_used docker_available docker_percent docker_mount < <(df -P -B1 "$docker_root" | tail -n 1)
    read -r backup_fs backup_blocks backup_used backup_available backup_percent backup_mount < <(df -P -B1 "$DOCUMENT_DEMO_BACKUP_DIR" | tail -n 1)
    mem_available_kib=''
    while read -r mem_key mem_value mem_unit; do
        if [[ "$mem_key" == MemAvailable: ]]; then
            mem_available_kib="$mem_value"
            break
        fi
    done < /proc/meminfo
    [[ "$storage_bytes" =~ ^[0-9]+$ && "$database_bytes" =~ ^[0-9]+$ && "$docker_available" =~ ^[0-9]+$ && "$backup_available" =~ ^[0-9]+$ && "$signatures_budget" =~ ^[0-9]+$ && "$mem_available_kib" =~ ^[0-9]+$ ]] || fail 'capacity measurement returned an invalid byte count'
    mem_available_bytes=$((mem_available_kib * 1024))
    required_docker=$((storage_bytes + database_bytes + signatures_budget + 2147483648))
    required_backup=$((storage_bytes + database_bytes + 2147483648))
    if [[ "$docker_fs" == "$backup_fs" ]]; then
        required_combined=$((storage_bytes * 2 + database_bytes * 2 + signatures_budget + 2147483648))
        (( docker_available >= required_combined )) || fail 'shared Docker/backup filesystem cannot cover clone, paired backup, signatures, and 2-GiB physical floor'
    else
        (( docker_available >= required_docker )) || fail 'Docker filesystem cannot cover target clone, signature budget, and 2-GiB physical floor'
        (( backup_available >= required_backup )) || fail 'backup filesystem cannot cover paired snapshot and 2-GiB physical floor'
    fi
    printf 'DockerRootDir=%s filesystem=%s free_bytes=%s; backup_dir=%s filesystem=%s free_bytes=%s\n' "$docker_root" "$docker_fs" "$docker_available" "$DOCUMENT_DEMO_BACKUP_DIR" "$backup_fs" "$backup_available"
    printf 'source_storage_app_bytes=%s source_database_bytes=%s signature_budget_bytes=%s required_docker_bytes=%s required_backup_bytes=%s MemAvailable_bytes=%s\n' "$storage_bytes" "$database_bytes" "$signatures_budget" "$required_docker" "$required_backup" "$mem_available_bytes"
    (( mem_available_bytes >= 4966055936 )) || fail 'MemAvailable is below the finite ClamAV+PostgreSQL+scanner-tmpfs budget'
    printf '\nApp container memory limit bytes (0 means unlimited):\n'
    docker inspect --format '{{.Name}} {{.HostConfig.Memory}}' "$SOURCE_APP"
    printf '\nNo startup, volume creation, source mutation, DB copy, or file copy was performed.\n'
}
start_infrastructure() {
    [[ "${DOCUMENT_DEMO_START_AUTHORIZED:-false}" == true ]] || fail 'parent operator must explicitly authorize infrastructure startup'
    preflight
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=app')" ]] || fail 'destination app must be stopped before infrastructure preparation'
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=document-maintenance')" ]] || fail 'document maintenance must be stopped before infrastructure preparation'
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=queue')" ]] || fail 'queue must be stopped before infrastructure preparation'
    compose up -d postgres clamav storage-init
}

start_app() {
    [[ "${DOCUMENT_DEMO_START_AUTHORIZED:-false}" == true ]] || fail 'parent operator must explicitly authorize HTTP app startup'
    load_contract
    [[ "$DOCUMENT_DEMO_PROJECT_NAME" == nexiam-document-demo ]] || fail 'HTTP activation is prohibited for recovery projects'
    compose config --quiet
    local docker_root docker_fs docker_blocks docker_used docker_available docker_percent docker_mount name
    docker_root="$(docker info --format '{{.DockerRootDir}}')" || fail 'cannot inspect Docker root directory'
    read -r docker_fs docker_blocks docker_used docker_available docker_percent docker_mount < <(df -P -B1 "$docker_root" | tail -n 1)
    check_target_volume_identity
    for name in "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_postgres_data" "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_app_storage" "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_clamav_signatures"; do
        docker volume inspect "$name" >/dev/null 2>&1 || fail "target volume was not provisioned after preflight: $name"
    done
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=app')" ]] || fail 'target app already running; refusing implicit recreation'
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=document-maintenance')" ]] || fail 'document maintenance must not be running during app startup'
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=queue')" ]] || fail 'queue must be stopped during app startup'
    restore_exec -c 'test ! -e /var/www/html/storage/.document-demo-restore-in-progress' || fail 'restore marker remains; app startup is fenced pending manual recovery review'
    compose up -d app
}

start_workers() {
    [[ "${DOCUMENT_DEMO_START_AUTHORIZED:-false}" == true ]] || fail 'parent operator must explicitly authorize worker startup'
    load_contract
    [[ "$DOCUMENT_DEMO_PROJECT_NAME" == nexiam-document-demo ]] || fail 'workers are prohibited for recovery projects'
    compose config --quiet
    local docker_root docker_fs blocks used available pct mount app status actual_key
    docker_root="$(docker info --format '{{.DockerRootDir}}')" || fail 'cannot inspect Docker root directory'
    read -r docker_fs blocks used available pct mount < <(df -P -B1 "$docker_root" | tail -n 1)
    check_target_volume_identity
    app="$(compose ps -q app)"
    [[ -n "$app" && "$app" != *$'\n'* ]] || fail 'exactly one demo app must already be running'
    docker exec "$app" test ! -e /var/www/html/storage/.document-demo-restore-in-progress || fail 'restore marker fences worker startup'
    docker exec "$app" php -r 'exit(getenv("DB_DATABASE") === "document_submission_demo" ? 0 : 1);' || fail 'app is not using the dedicated demo database'
    actual_key="$(docker exec "$app" php -r 'echo hash("sha256", getenv("APP_KEY") ?: "");')"
    [[ "$actual_key" == "$KEY_FINGERPRINT" ]] || fail 'running app key does not match protected key'
    status="$(docker exec "$app" curl -sS --max-time 5 -o /dev/null -w '%{http_code}' http://127.0.0.1:8000/)" || fail 'cannot verify demo HTTP readiness'
    [[ "$status" == 200 ]] || fail 'app must be ready and out of maintenance before workers start'
    compose --profile document-maintenance --profile incumbent-queue up -d document-maintenance queue
}

serve_origin() {
    [[ "${DOCUMENT_DEMO_START_AUTHORIZED:-false}" == true ]] || fail 'parent operator must explicitly authorize the canonical origin'
    load_contract
    [[ "$DOCUMENT_DEMO_PROJECT_NAME" == nexiam-document-demo && "${DOCUMENT_DEMO_HTTP_PORT:-18882}" == 18002 && "$DOCUMENT_DEMO_SECURE_COOKIE" == true && "${DOCUMENT_DEMO_APP_ENV:-production}" == production && "$DOCUMENT_DEMO_APP_URL" == https://* ]] || fail 'canonical origin requires the dedicated production HTTPS configuration'
    local app upstream actual_image
    app="$(compose ps -q app)"
    [[ -n "$app" && "$app" != *$'\n'* ]] || fail 'exactly one canonical demo app must be running'
    actual_image="$(docker inspect --format '{{.Image}}' "$app")"
    [[ "$actual_image" == "$DOCUMENT_DEMO_APP_IMAGE" ]] || fail 'canonical app image differs from the verified candidate'
    docker exec "$app" php -r 'exit(getenv("DB_DATABASE") === "document_submission_demo" ? 0 : 1);' || fail 'canonical app is not using the dedicated database'
    upstream="$(docker inspect --format '{{(index .NetworkSettings.Networks "nexiam-document-demo_document_demo_private").IPAddress}}' "$app")"
    [[ "$upstream" =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]] || fail 'canonical private application address is unavailable'
    command -v socat >/dev/null || fail 'existing host socat binary is unavailable'
    printf 'Canonical origin listening on 127.0.0.1:18002 for verified demo app %s\n' "$app"
    exec socat -T 90 TCP4-LISTEN:18002,bind=127.0.0.1,reuseaddr,fork,max-children=32 "TCP4:$upstream:8000,connect-timeout=3"
}

check_snapshot_path() {
    local path="$1" parent backup_dir
    [[ "$path" == /* ]] || fail 'snapshot directory path must be absolute'
    [[ ! -e "$path" ]] || fail 'snapshot destination already exists; refusing overwrite'
    parent="$(realpath -e -- "$(dirname -- "$path")")" || fail 'snapshot parent directory must already exist'
    backup_dir="$(realpath -e -- "$DOCUMENT_DEMO_BACKUP_DIR")" || fail 'protected backup directory is unavailable'
    [[ "$parent" == "$backup_dir" ]] || fail 'snapshot must be a direct child of DOCUMENT_DEMO_BACKUP_DIR'
    [[ "$(stat -c '%a' "$parent")" == 700 || "$(stat -c '%a' "$parent")" == 750 ]] || fail 'snapshot parent directory mode must be 0700 or 0750'
}

require_maintenance() {
    local container="$1" status
    status="$(docker exec "$container" curl -sS --max-time 5 -o /dev/null -w '%{http_code}' http://127.0.0.1:8000/)" || fail 'could not verify source maintenance response'
    [[ "$status" == 503 ]] || fail 'paired snapshot requires actual Laravel maintenance mode (HTTP 503) in addition to operator write-quiescence attestation'
}

backup() {
    local destination="$1" tmp
    preflight
    check_snapshot_path "$destination"
    docker inspect "$SOURCE_APP" "$SOURCE_PG" >/dev/null || fail 'expected source containers are not both present'
    [[ "$(docker inspect --format '{{.State.Running}}' "$SOURCE_APP")" == true ]] || fail 'source app is not running'
    [[ "$(docker inspect --format '{{.State.Running}}' "$SOURCE_PG")" == true ]] || fail 'source postgres is not running'
    [[ "${DOCUMENT_DEMO_SOURCE_WRITE_QUIESCED:-false}" == true ]] || fail 'source database/storage writes must be quiesced by the parent operator for the paired source snapshot'
    require_maintenance "$SOURCE_APP"
    docker exec "$SOURCE_APP" php -r 'if (getenv("DB_DATABASE") !== "nexiam_public_ispsc_20261016") { exit(1); }' >/dev/null 2>&1 || fail 'source app DB_DATABASE is not the exact protected public database'
    local source_key_fingerprint
    source_key_fingerprint="$(docker exec "$SOURCE_APP" php -r 'echo hash("sha256", getenv("APP_KEY") ?: ""), PHP_EOL;')" || fail 'could not fingerprint source APP_KEY'
    [[ "$source_key_fingerprint" == "$KEY_FINGERPRINT" ]] || fail 'protected APP_KEY fingerprint does not match source runtime key'
    tmp="${destination}.partial.$$"
    mkdir -m 700 -- "$tmp"
    trap 'rm -rf -- "$tmp"' ERR INT TERM
    printf 'Capturing read-only PostgreSQL custom dump of %s ...\n' "$SOURCE_DB"
    pg_command "$SOURCE_PG" "$SOURCE_DB_PASSWORD" pg_dump -U "$SOURCE_DB_USER" -d "$SOURCE_DB" --format=custom --no-owner --no-acl > "$tmp/database.dump"
    [[ -s "$tmp/database.dump" ]] || fail 'database dump is empty'
    printf 'Capturing read-only storage/app archive from %s ...\n' "$SOURCE_APP"
    docker exec "$SOURCE_APP" tar -C /var/www/html/storage -cf - app > "$tmp/storage-app.tar"
    [[ -s "$tmp/storage-app.tar" ]] || fail 'storage archive is empty'
    local db_sha storage_sha db_bytes storage_bytes
    db_sha="$(sha256sum "$tmp/database.dump" | cut -d ' ' -f 1)"
    storage_sha="$(sha256sum "$tmp/storage-app.tar" | cut -d ' ' -f 1)"
    db_bytes="$(stat -c '%s' "$tmp/database.dump")"
    storage_bytes="$(stat -c '%s' "$tmp/storage-app.tar")"
    cat > "$tmp/MANIFEST" <<MANIFEST
format=document-demo-paired-backup-v1
created_utc=$(date -u +%Y-%m-%dT%H:%M:%SZ)
source_database=$SOURCE_DB
snapshot_origin=public-source
target_database=$TARGET_DB
source_app_container=$SOURCE_APP
source_postgres_container=$SOURCE_PG
app_key_sha256=$KEY_FINGERPRINT
database_dump_bytes=$db_bytes
database_dump_sha256=$db_sha
storage_app_tar_bytes=$storage_bytes
storage_app_tar_sha256=$storage_sha
MANIFEST
    chmod 600 "$tmp/MANIFEST" "$tmp/database.dump" "$tmp/storage-app.tar"
    sync -f "$tmp/database.dump" "$tmp/storage-app.tar" "$tmp/MANIFEST"
    mv -- "$tmp" "$destination"
    trap - ERR INT TERM
    printf 'Protected paired snapshot created: %s\n' "$destination"
    printf 'DB bytes/hash: %s %s\nStorage bytes/hash: %s %s\nKey fingerprint: %s\n' "$db_bytes" "$db_sha" "$storage_bytes" "$storage_sha" "$KEY_FINGERPRINT"
    printf 'No source files or database rows were changed. Retain this snapshot; deletion is manual and separately authorized.\n'
}
backup_demo() {
    local destination="$1" app pg app_id pg_id source_key_fingerprint tmp db_sha storage_sha db_bytes storage_bytes
    load_contract
    check_snapshot_path "$destination"
    compose config --quiet
    local docker_root docker_fs docker_blocks docker_used docker_available docker_percent docker_mount backup_fs backup_blocks backup_used backup_available backup_percent backup_mount name source_storage_bytes source_database_bytes required_backup_bytes
    docker_root="$(docker info --format '{{.DockerRootDir}}')" || fail 'cannot inspect Docker root directory'
    read -r docker_fs docker_blocks docker_used docker_available docker_percent docker_mount < <(df -P -B1 "$docker_root" | tail -n 1)
    read -r backup_fs backup_blocks backup_used backup_available backup_percent backup_mount < <(df -P -B1 "$DOCUMENT_DEMO_BACKUP_DIR" | tail -n 1)
    check_target_volume_identity
    for name in "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_postgres_data" "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_app_storage" "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_clamav_signatures"; do
        docker volume inspect "$name" >/dev/null 2>&1 || fail "demo snapshot requires an existing target volume: $name"
    done
    [[ "${DOCUMENT_DEMO_DEMO_WRITE_QUIESCED:-false}" == true ]] || fail 'demo database/storage writes must be quiesced by the parent operator for a paired recovery snapshot'
    app="$(compose ps -q app)"
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=document-maintenance')" ]] || fail 'document-maintenance must be stopped during paired demo backup'
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=queue')" ]] || fail 'queue must be stopped during paired demo backup'
    pg="$(compose ps -q postgres)"
    [[ -n "$app" && -n "$pg" ]] || fail 'document-demo app and PostgreSQL must already be running'
    [[ "$app" != *$'\n'* && "$pg" != *$'\n'* ]] || fail 'demo backup requires exactly one app and PostgreSQL container'
    app_id="$(docker inspect --format '{{.Name}}' "$app" | cut -c 2-)"
    require_maintenance "$app"
    pg_id="$(docker inspect --format '{{.Name}}' "$pg" | cut -c 2-)"
    docker exec "$app" php -r 'if (getenv("DB_DATABASE") !== "document_submission_demo") { exit(1); }' >/dev/null 2>&1 || fail 'demo app DB_DATABASE is not the exact target database'
    source_key_fingerprint="$(docker exec "$app" php -r 'echo hash("sha256", getenv("APP_KEY") ?: ""), PHP_EOL;')" || fail 'could not fingerprint demo APP_KEY'
    [[ "$source_key_fingerprint" == "$KEY_FINGERPRINT" ]] || fail 'protected APP_KEY fingerprint does not match demo runtime key'
    source_storage_bytes="$(docker exec "$app" du -sb /var/www/html/storage/app | cut -f 1)"
    source_database_bytes="$(pg_command "$pg" "$DB_PASSWORD_VALUE" psql -U document_submission_demo -d "$TARGET_DB" -Atqc "SELECT pg_database_size(current_database())")"
    [[ "$source_storage_bytes" =~ ^[0-9]+$ && "$source_database_bytes" =~ ^[0-9]+$ ]] || fail 'demo backup sizing measurement failed'
    required_backup_bytes=$((source_storage_bytes + source_database_bytes + 2147483648))
    if [[ "$docker_fs" == "$backup_fs" ]]; then
        (( docker_available >= required_backup_bytes )) || fail 'demo backup would breach the shared 2-GiB physical floor'
    else
        (( docker_available >= 2147483648 )) || fail 'Docker volume filesystem is below its 2-GiB physical floor'
        (( backup_available >= required_backup_bytes )) || fail 'backup filesystem cannot retain paired demo snapshot and 2-GiB floor'
    fi
    tmp="${destination}.partial.$$"
    mkdir -m 700 -- "$tmp"
    trap 'rm -rf -- "$tmp"' ERR INT TERM
    printf 'Capturing read-only paired backup of %s ...\n' "$TARGET_DB"
    pg_command "$pg" "$DB_PASSWORD_VALUE" pg_dump -U document_submission_demo -d "$TARGET_DB" --format=custom --no-owner --no-acl > "$tmp/database.dump"
    docker exec "$app" tar -C /var/www/html/storage -cf - app > "$tmp/storage-app.tar"
    [[ -s "$tmp/database.dump" && -s "$tmp/storage-app.tar" ]] || fail 'database or storage backup is empty'
    db_sha="$(sha256sum "$tmp/database.dump" | cut -d ' ' -f 1)"
    storage_sha="$(sha256sum "$tmp/storage-app.tar" | cut -d ' ' -f 1)"
    db_bytes="$(stat -c '%s' "$tmp/database.dump")"
    storage_bytes="$(stat -c '%s' "$tmp/storage-app.tar")"
    cat > "$tmp/MANIFEST" <<MANIFEST
format=document-demo-paired-backup-v1
created_utc=$(date -u +%Y-%m-%dT%H:%M:%SZ)
source_database=$TARGET_DB
snapshot_origin=document-demo
target_database=$TARGET_DB
source_app_container=$app_id
source_postgres_container=$pg_id
app_key_sha256=$KEY_FINGERPRINT
database_dump_bytes=$db_bytes
database_dump_sha256=$db_sha
storage_app_tar_bytes=$storage_bytes
storage_app_tar_sha256=$storage_sha
MANIFEST
    chmod 600 "$tmp/MANIFEST" "$tmp/database.dump" "$tmp/storage-app.tar"
    sync -f "$tmp/database.dump" "$tmp/storage-app.tar" "$tmp/MANIFEST"
    mv -- "$tmp" "$destination"
    trap - ERR INT TERM
    printf 'Protected paired demo backup created: %s\n' "$destination"
    printf 'DB bytes/hash: %s %s\nStorage bytes/hash: %s %s\nKey fingerprint: %s\n' "$db_bytes" "$db_sha" "$storage_bytes" "$storage_sha" "$KEY_FINGERPRINT"
    printf 'Snapshot retained; no automatic pruning or deletion is performed.\n'
}


read_manifest_value() {
    local path="$1" wanted="$2" line
    while IFS= read -r line || [[ -n "$line" ]]; do
        [[ "$line" == "$wanted="* ]] && { printf '%s' "${line#*=}"; return 0; }
    done < "$path"
    return 1
}

restore() {
    local snapshot="$1" expected actual table_count app_empty snapshot_origin snapshot_db
    load_contract
    [[ -d "$snapshot" && -f "$snapshot/MANIFEST" && -f "$snapshot/database.dump" && -f "$snapshot/storage-app.tar" ]] || fail 'snapshot is incomplete'
    [[ "$(realpath -e -- "$(dirname -- "$snapshot")")" == "$(realpath -e -- "$DOCUMENT_DEMO_BACKUP_DIR")" ]] || fail 'snapshot must be a direct child of the protected backup directory'
    [[ "$(stat -c '%a' "$snapshot")" == 700 ]] || fail 'snapshot directory mode must be 0700'
    [[ "$(stat -c '%a' "$snapshot/MANIFEST")" == 600 && "$(stat -c '%a' "$snapshot/database.dump")" == 600 && "$(stat -c '%a' "$snapshot/storage-app.tar")" == 600 ]] || fail 'snapshot files must be mode 0600'
    [[ "$(read_manifest_value "$snapshot/MANIFEST" format)" == document-demo-paired-backup-v1 ]] || fail 'unknown snapshot format'
    snapshot_origin="$(read_manifest_value "$snapshot/MANIFEST" snapshot_origin)" || fail 'snapshot origin missing'
    snapshot_db="$(read_manifest_value "$snapshot/MANIFEST" source_database)" || fail 'snapshot source database missing'
    [[ "$(read_manifest_value "$snapshot/MANIFEST" target_database)" == "$TARGET_DB" ]] || fail 'snapshot destination database mismatch'
    [[ ( "$snapshot_origin" == public-source && "$snapshot_db" == "$SOURCE_DB" ) || ( "$snapshot_origin" == document-demo && "$snapshot_db" == "$TARGET_DB" ) ]] || fail 'snapshot source identity mismatch'
    [[ "$(read_manifest_value "$snapshot/MANIFEST" app_key_sha256)" == "$KEY_FINGERPRINT" ]] || fail 'APP_KEY fingerprint mismatch; refusing restore'
    expected="$(read_manifest_value "$snapshot/MANIFEST" database_dump_sha256)"
    actual="$(sha256sum "$snapshot/database.dump" | cut -d ' ' -f 1)"
    [[ "$actual" == "$expected" && "$(stat -c '%s' "$snapshot/database.dump")" == "$(read_manifest_value "$snapshot/MANIFEST" database_dump_bytes)" ]] || fail 'database dump checksum/length mismatch'
    expected="$(read_manifest_value "$snapshot/MANIFEST" storage_app_tar_sha256)"
    actual="$(sha256sum "$snapshot/storage-app.tar" | cut -d ' ' -f 1)"
    [[ "$actual" == "$expected" && "$(stat -c '%s' "$snapshot/storage-app.tar")" == "$(read_manifest_value "$snapshot/MANIFEST" storage_app_tar_bytes)" ]] || fail 'storage checksum/length mismatch'

    local docker_root docker_fs docker_blocks docker_used docker_available docker_percent docker_mount name expected_app_db expected_app_key app_id container_env line
    docker_root="$(docker info --format '{{.DockerRootDir}}')" || fail 'cannot inspect Docker root directory'
    read -r docker_fs docker_blocks docker_used docker_available docker_percent docker_mount < <(df -P -B1 "$docker_root" | tail -n 1)
    compose config --quiet
    check_target_volume_identity
    for name in "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_postgres_data" "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_app_storage" "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_clamav_signatures"; do
        docker volume inspect "$name" >/dev/null 2>&1 || fail "restore target volume must already exist: $name"
    done
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=app')" ]] || fail 'destination app must be stopped during restore to fence HTTP'
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=document-maintenance')" ]] || fail 'document maintenance must be stopped during restore'
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=queue')" ]] || fail 'queue must be stopped during restore'
    local target_pg_id
    target_pg_id="$(compose ps -q postgres)"
    [[ -n "$target_pg_id" ]] || fail 'destination PostgreSQL must be running; app and maintenance must remain stopped'
    if [[ "$snapshot_origin" == public-source ]]; then
        docker inspect "$SOURCE_PG" >/dev/null || fail 'protected source PostgreSQL container is not present'
        [[ "$(docker inspect --format '{{.Id}}' "$SOURCE_PG")" != "$target_pg_id" ]] || fail 'source and destination PostgreSQL containers must differ'
    fi
    app_id="$(docker ps -aq --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=app')"
    if [[ -n "$app_id" ]]; then
        container_env="$(docker inspect --format '{{range .Config.Env}}{{println .}}{{end}}' "$app_id")" || fail 'cannot inspect stopped destination app configuration'
        expected_app_db=''
        expected_app_key=''
        while IFS= read -r line; do
            case "$line" in
                DB_DATABASE=*) expected_app_db="${line#*=}" ;;
                APP_KEY=*) expected_app_key="${line#*=}" ;;
            esac
        done <<< "$container_env"
        [[ "$expected_app_db" == "$TARGET_DB" ]] || fail 'stopped destination app does not point to the exact demo database'
        [[ "$(printf '%s' "$expected_app_key" | sha256sum | cut -d ' ' -f 1)" == "$KEY_FINGERPRINT" ]] || fail 'stopped destination app key does not match protected key'
    fi

    local target_db
    target_db="$(compose exec -T postgres psql -U document_submission_demo -d "$TARGET_DB" -Atqc "SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname NOT IN ('pg_catalog','information_schema') AND n.nspname NOT LIKE 'pg_toast%' AND c.relkind IN ('r','p','v','m','S','f')")" || fail 'target PostgreSQL unavailable'
    [[ "$target_db" == 0 ]] || fail "target DB is not empty ($target_db user relations); refusing overwrite"
    if ! app_empty="$(restore_exec -c 'test -d /var/www/html/storage/app && find /var/www/html/storage/app -mindepth 1 -print -quit')"; then
        fail 'target storage inspection failed; refusing restore'
    fi
    [[ -z "$app_empty" ]] || fail 'target storage/app is not empty; refusing overwrite'
    if restore_exec -c 'test ! -e /var/www/html/storage/.document-demo-restore-in-progress'; then
        :
    else
        fail 'restore-in-progress marker exists; previous restore needs manual investigation'
    fi
    docker exec -i "$target_pg_id" pg_restore --list < "$snapshot/database.dump" >/dev/null || fail 'database dump archive is unreadable'
    restore_exec -c 'tar -tf - >/dev/null' < "$snapshot/storage-app.tar" || fail 'storage archive is unreadable'
    restore_exec -c 'test ! -e /var/www/html/storage/.document-demo-restore-in-progress && : > /var/www/html/storage/.document-demo-restore-in-progress' || fail 'could not establish persistent restore fail-stop marker'
    printf 'Restoring into empty %s; app HTTP and maintenance are fenced, and the restore marker will remain on any failure.\n' "$TARGET_DB"
    docker exec -i "$target_pg_id" pg_restore -U document_submission_demo -d "$TARGET_DB" --no-owner --no-acl --exit-on-error < "$snapshot/database.dump"
    restore_exec -c 'tar -C /var/www/html/storage -xf -' < "$snapshot/storage-app.tar"
    table_count="$(compose exec -T postgres psql -U document_submission_demo -d "$TARGET_DB" -Atqc "SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname NOT IN ('pg_catalog','information_schema') AND n.nspname NOT LIKE 'pg_toast%' AND c.relkind IN ('r','p','v','m','S','f')")"
    [[ "$table_count" -gt 0 ]] || fail 'restored database has no user relations'
    if ! app_readback="$(restore_exec -c 'test -d /var/www/html/storage/app && find /var/www/html/storage/app -mindepth 1 -print -quit')"; then
        fail 'restored storage readback failed; restore marker retained'
    fi
    restore_exec -c 'test -f /var/www/html/storage/.document-demo-restore-in-progress && unlink /var/www/html/storage/.document-demo-restore-in-progress' || fail 'restore completed but marker removal failed; keep app stopped for manual review'
    printf 'Paired restore completed. User relation count: %s. Recheck preservation vectors and checksums before app startup.\n' "$table_count"
    printf 'No source DB/storage changed; no rollback, overwrite, or automatic snapshot cleanup was performed.\n'
}

recovery_guard() {
    [[ "$DOCUMENT_DEMO_PROJECT_NAME" =~ ^nexiam-document-demo-recovery-[a-z0-9][a-z0-9-]{0,23}$ ]] || fail 'recovery operations require a distinct recovery project name'
    [[ "${DOCUMENT_DEMO_START_AUTHORIZED:-false}" == true ]] || fail 'parent operator must explicitly authorize recovery startup'
}

start_recovery() {
    local snapshot="$1" storage_bytes dump_bytes docker_root docker_fs available fs blocks used pct mount required mem_kib
    load_contract
    recovery_guard
    [[ -d "$snapshot" && -f "$snapshot/MANIFEST" && -f "$snapshot/database.dump" && -f "$snapshot/storage-app.tar" ]] || fail 'snapshot is incomplete'
    [[ "$(realpath -e -- "$(dirname -- "$snapshot")")" == "$(realpath -e -- "$DOCUMENT_DEMO_BACKUP_DIR")" ]] || fail 'snapshot must be a direct child of the protected backup directory'
    storage_bytes="$(stat -c '%s' "$snapshot/storage-app.tar")"
    dump_bytes="$(stat -c '%s' "$snapshot/database.dump")"
    docker_root="$(docker info --format '{{.DockerRootDir}}')" || fail 'cannot inspect Docker root directory'
    read -r fs blocks used available pct mount < <(df -P -B1 "$docker_root" | tail -n 1)
    [[ "$storage_bytes" =~ ^[0-9]+$ && "$dump_bytes" =~ ^[0-9]+$ && "$available" =~ ^[0-9]+$ ]] || fail 'recovery capacity measurement failed'
    required=$((storage_bytes + dump_bytes * 2 + 134217728 + 2147483648))
    (( available >= required )) || fail 'Docker filesystem lacks uncompressed storage archive, conservative PostgreSQL restore budget, and 2-GiB floor'
    mem_kib="$(awk '$1=="MemAvailable:" {print $2}' /proc/meminfo)"
    [[ "$mem_kib" =~ ^[0-9]+$ ]] && (( mem_kib * 1024 >= 1073741824 )) || fail 'MemAvailable is below finite PostgreSQL/CLI recovery budget'
    compose config --quiet
    docker_fs="$fs"
    check_target_volume_identity
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=app')" ]] || fail 'recovery project may not run HTTP'
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=document-maintenance')" ]] || fail 'recovery project may not run maintenance'
    [[ -z "$(docker ps -q --filter "label=com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --filter 'label=com.docker.compose.service=queue')" ]] || fail 'recovery project may not run a queue'
    compose up -d --wait --wait-timeout 60 postgres
    compose run --rm -T --no-deps storage-init
    docker volume create --driver local --label "com.docker.compose.project=$DOCUMENT_DEMO_PROJECT_NAME" --label 'com.docker.compose.volume=document_demo_clamav_signatures' "${DOCUMENT_DEMO_PROJECT_NAME}_document_demo_clamav_signatures"
    printf 'Recovery target started without HTTP or recurring maintenance; Docker free=%s required=%s storage_archive=%s database_dump=%s\n' "$available" "$required" "$storage_bytes" "$dump_bytes"
}

readback() {
    load_contract
    [[ "$DOCUMENT_DEMO_PROJECT_NAME" =~ ^nexiam-document-demo-recovery-[a-z0-9][a-z0-9-]{0,23}$ ]] || fail 'readback requires a distinct recovery project name'
    compose exec -T postgres psql -U document_submission_demo -d "$TARGET_DB" -Atqc "SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname NOT IN ('pg_catalog','information_schema') AND n.nspname NOT LIKE 'pg_toast%' AND c.relkind IN ('r','p','v','m','S','f')"
    restore_exec -c 'test -d /var/www/html/storage/app && find /var/www/html/storage/app -mindepth 1 -maxdepth 1 -printf "%f\n" | sort'
}

main() {
    (($# >= 1)) || { usage >&2; exit 2; }
    case "$1" in
        preflight) (($# == 1)) || fail 'preflight accepts no positional arguments'; preflight ;;
        start-infrastructure) (($# == 1)) || fail 'start-infrastructure accepts no positional arguments'; start_infrastructure ;;
        start-app) (($# == 1)) || fail 'start-app accepts no positional arguments'; start_app ;;
        start-workers) (($# == 1)) || fail 'start-workers accepts no positional arguments'; start_workers ;;
        serve-origin) (($# == 1)) || fail 'serve-origin accepts no positional arguments'; serve_origin ;;
        start-recovery) (($# == 2)) || { usage >&2; exit 2; }; start_recovery "$2" ;;
        readback) (($# == 1)) || fail 'readback accepts no positional arguments'; readback ;;
        backup) (($# == 2)) || { usage >&2; exit 2; }; backup "$2" ;;
        backup-demo) (($# == 2)) || { usage >&2; exit 2; }; backup_demo "$2" ;;
        restore) (($# == 2)) || { usage >&2; exit 2; }; restore "$2" ;;
        *) usage >&2; exit 2 ;;
    esac
}

main "$@"
