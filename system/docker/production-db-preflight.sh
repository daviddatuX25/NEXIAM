#!/usr/bin/env bash
set -euo pipefail

readonly project_name='nexiam-icat-production-db'
readonly expected_network_name='nexiam-icat-production-db-private'
readonly compose_file="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P)/compose.production-db.yaml"
readonly source_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P)"
readonly postgres_manifest_sha256='57c72fd2a128e416c7fcc499958864df5301e940bca0a56f58fddf30ffc07777'
readonly cert_helper_image='php:8.4-fpm-bookworm@sha256:d06de9c7eb5a70c808ed049577ec9df0e55addb56bceb5e5931d239cd8a6ce28'
fail() {
    printf '%s\n' "$1" >&2
    exit 2
}

: "${NEXIAM_PG_PREFLIGHT_ENV_FILE:?Export NEXIAM_PG_PREFLIGHT_ENV_FILE to the owner-protected PostgreSQL manifest}"
[[ "$NEXIAM_PG_PREFLIGHT_ENV_FILE" == /* && -f "$NEXIAM_PG_PREFLIGHT_ENV_FILE" && ! -L "$NEXIAM_PG_PREFLIGHT_ENV_FILE" ]] || fail 'PostgreSQL manifest must be an absolute regular non-symlink file.'
manifest_file="$(realpath "$NEXIAM_PG_PREFLIGHT_ENV_FILE")"
case "$manifest_file" in
    "$source_root"/*) fail 'PostgreSQL manifest must be outside the source tree.' ;;
esac
operator_uid="$(id -u)"
manifest_owner="$(stat -c '%u' "$manifest_file")"
manifest_mode="$(stat -c '%a' "$manifest_file")"
manifest_parent="$(dirname "$manifest_file")"
parent_owner="$(stat -c '%u' "$manifest_parent")"
parent_mode="$(stat -c '%a' "$manifest_parent")"
parent_mode_value=$((8#$parent_mode))
[[ ("$manifest_owner" == "$operator_uid" || "$manifest_owner" == 0) && ("$manifest_mode" == 400 || "$manifest_mode" == 600) ]] || fail 'PostgreSQL manifest owner or mode is unsafe.'
[[ "$parent_owner" == "$operator_uid" || "$parent_owner" == 0 ]] || fail 'PostgreSQL manifest parent directory owner is unsafe.'
(( (parent_mode_value & 0022) == 0 )) || fail 'PostgreSQL manifest parent directory is writable by untrusted users.'

allowed_keys=(
    COMPOSE_PROJECT_NAME
    NEXIAM_PG_DOCKER_ID NEXIAM_PG_IMAGE_ID NEXIAM_PG_STATE NEXIAM_PG_EXPECTED_SYSTEM_IDENTIFIER NEXIAM_PG_LOCK_FILE
    NEXIAM_PG_TARGET_ID NEXIAM_PG_ADDRESS NEXIAM_PG_NETWORK NEXIAM_PG_NETWORK_ID NEXIAM_PG_SUBNET NEXIAM_PG_GATEWAY
    NEXIAM_PG_VOLUME NEXIAM_PG_VOLUME_IDENTITY NEXIAM_PG_VOLUME_DRIVER NEXIAM_PG_VOLUME_MOUNTPOINT
    NEXIAM_PG_OWNER_SECRET NEXIAM_PG_OWNER_SECRET_SHA256
    NEXIAM_PG_RUNTIME_SECRET NEXIAM_PG_RUNTIME_SECRET_SHA256
    NEXIAM_PG_SERVER_CERT NEXIAM_PG_SERVER_CERT_SHA256
    NEXIAM_PG_SERVER_KEY NEXIAM_PG_SERVER_KEY_SHA256
    NEXIAM_PG_CA_CERT NEXIAM_PG_CA_CERT_SHA256
    NEXIAM_PG_COMPOSE_SHA256 NEXIAM_PG_INIT_SHA256 NEXIAM_PG_ENTRYPOINT_SHA256
    NEXIAM_PG_HBA_SHA256 NEXIAM_PG_HEALTH_SHA256 NEXIAM_PG_CERT_HELPER_IMAGE_ID
)
declare -A manifest=()
while IFS= read -r line || [[ -n "$line" ]]; do
    [[ -z "$line" || "$line" == \#* ]] && continue
    [[ "$line" =~ ^([A-Za-z_][A-Za-z0-9_]*)=(.*)$ ]] || fail 'PostgreSQL manifest has an invalid line.'
    key="${BASH_REMATCH[1]}"
    value="${BASH_REMATCH[2]}"
    allowed=false
    for allowed_key in "${allowed_keys[@]}"; do
        if [[ "$key" == "$allowed_key" ]]; then
            allowed=true
            break
        fi
    done
    [[ "$allowed" == true ]] || fail 'PostgreSQL manifest contains an unsupported key.'
    [[ ! ${manifest[$key]+present} ]] || fail 'PostgreSQL manifest contains a duplicate key.'
    manifest[$key]="$value"
done < "$manifest_file"

required_keys=(
    NEXIAM_PG_DOCKER_ID NEXIAM_PG_IMAGE_ID NEXIAM_PG_STATE NEXIAM_PG_EXPECTED_SYSTEM_IDENTIFIER NEXIAM_PG_LOCK_FILE
    NEXIAM_PG_TARGET_ID NEXIAM_PG_ADDRESS NEXIAM_PG_NETWORK NEXIAM_PG_NETWORK_ID NEXIAM_PG_SUBNET NEXIAM_PG_GATEWAY
    NEXIAM_PG_VOLUME NEXIAM_PG_VOLUME_IDENTITY NEXIAM_PG_VOLUME_DRIVER NEXIAM_PG_VOLUME_MOUNTPOINT
    NEXIAM_PG_OWNER_SECRET NEXIAM_PG_OWNER_SECRET_SHA256
    NEXIAM_PG_RUNTIME_SECRET NEXIAM_PG_RUNTIME_SECRET_SHA256
    NEXIAM_PG_SERVER_CERT NEXIAM_PG_SERVER_CERT_SHA256
    NEXIAM_PG_SERVER_KEY NEXIAM_PG_SERVER_KEY_SHA256
    NEXIAM_PG_CA_CERT NEXIAM_PG_CA_CERT_SHA256
    NEXIAM_PG_COMPOSE_SHA256 NEXIAM_PG_INIT_SHA256 NEXIAM_PG_ENTRYPOINT_SHA256
    NEXIAM_PG_HBA_SHA256 NEXIAM_PG_HEALTH_SHA256 NEXIAM_PG_CERT_HELPER_IMAGE_ID
)
for key in "${required_keys[@]}"; do
    [[ ${manifest[$key]+present} ]] || fail 'PostgreSQL manifest is missing a required identity or path.'
    if inherited="$(printenv "$key" 2>/dev/null)"; then
        [[ "$inherited" == "${manifest[$key]}" ]] || fail 'Inherited PostgreSQL setting conflicts with the owner-protected manifest.'
    fi
    export "$key=${manifest[$key]}"
done
project_from_manifest="${manifest[COMPOSE_PROJECT_NAME]:-}"
[[ -z "$project_from_manifest" || "$project_from_manifest" == "$project_name" ]] || fail 'Manifest requests a conflicting Compose project name.'
[[ ! ${COMPOSE_PROJECT_NAME+x} || "$COMPOSE_PROJECT_NAME" == "$project_name" ]] || fail 'Conflicting COMPOSE_PROJECT_NAME is not allowed.'
export COMPOSE_PROJECT_NAME="$project_name"
# This lock serializes cooperating invocations only; manual Docker administrators are outside its scope.
lock_file="${manifest[NEXIAM_PG_LOCK_FILE]}"
[[ "$lock_file" == /* && ! -L "$lock_file" ]] || fail 'PostgreSQL operator lock path must be absolute and not a symlink.'
lock_file="$(realpath -m "$lock_file")"
case "$lock_file" in
    "$source_root"/*) fail 'PostgreSQL operator lock must be outside the source tree.' ;;
esac
lock_parent="$(dirname "$lock_file")"
[[ -d "$lock_parent" && ! -L "$lock_parent" ]] || fail 'PostgreSQL operator-lock parent directory must already exist and not be a symlink.'
lock_parent_owner="$(stat -c '%u' "$lock_parent")"
lock_parent_mode="$(stat -c '%a' "$lock_parent")"
lock_parent_mode_value=$((8#$lock_parent_mode))
[[ "$lock_parent_owner" == "$operator_uid" || "$lock_parent_owner" == 0 ]] || fail 'PostgreSQL operator-lock parent directory owner is unsafe.'
(( (lock_parent_mode_value & 0022) == 0 )) || fail 'PostgreSQL operator-lock parent directory is writable by untrusted users.'
if [[ -e "$lock_file" || -L "$lock_file" ]]; then
    [[ -f "$lock_file" && ! -L "$lock_file" && "$(stat -c '%u' "$lock_file")" == "$operator_uid" && "$(stat -c '%a' "$lock_file")" == 600 ]] || fail 'PostgreSQL operator lock file owner or mode is unsafe.'
fi
umask 077
exec {db_lock_fd}>>"$lock_file" || fail 'Could not open the PostgreSQL operator lock.'
[[ "$(stat -c '%u' "$lock_file")" == "$operator_uid" && "$(stat -c '%a' "$lock_file")" == 600 ]] || fail 'PostgreSQL operator lock file owner or mode is unsafe.'
command -v flock >/dev/null 2>&1 || fail 'flock is required to serialize PostgreSQL operator actions.'
flock -n "$db_lock_fd" || fail 'Another cooperating operator holds the PostgreSQL deployment lock.'

[[ "${NEXIAM_PG_NETWORK}" == "$expected_network_name" ]] || fail 'Manifest network name does not match the dedicated PostgreSQL network.'
[[ "${NEXIAM_PG_VOLUME}" =~ ^[a-zA-Z0-9][a-zA-Z0-9_.-]*$ ]] || fail 'Manifest volume name is invalid.'
[[ "${NEXIAM_PG_TARGET_ID}" =~ ^[0-9a-f]{32}$ ]] || fail 'Manifest target identity is invalid.'
[[ "$NEXIAM_PG_DOCKER_ID" =~ ^([[:xdigit:]]{64}|[[:xdigit:]]{8}-[[:xdigit:]]{4}-[[:xdigit:]]{4}-[[:xdigit:]]{4}-[[:xdigit:]]{12})$ && "$NEXIAM_PG_IMAGE_ID" =~ ^sha256:[0-9a-f]{64}$ ]] || fail 'Manifest daemon or image identity is invalid.'
[[ "$NEXIAM_PG_CERT_HELPER_IMAGE_ID" =~ ^sha256:[0-9a-f]{64}$ ]] || fail 'Certificate-helper image identity is invalid.'
for key in NEXIAM_PG_OWNER_SECRET_SHA256 NEXIAM_PG_RUNTIME_SECRET_SHA256 NEXIAM_PG_SERVER_CERT_SHA256 NEXIAM_PG_SERVER_KEY_SHA256 NEXIAM_PG_CA_CERT_SHA256 NEXIAM_PG_COMPOSE_SHA256 NEXIAM_PG_INIT_SHA256 NEXIAM_PG_ENTRYPOINT_SHA256 NEXIAM_PG_HBA_SHA256 NEXIAM_PG_HEALTH_SHA256; do
    [[ "${manifest[$key]}" =~ ^[0-9a-f]{64}$ ]] || fail 'Manifest contains an invalid SHA-256 identity.'
done
case "$NEXIAM_PG_STATE" in
    fresh-empty)
        [[ -z "$NEXIAM_PG_EXPECTED_SYSTEM_IDENTIFIER" ]] || fail 'Fresh-empty state must not specify a prior system identifier.'
        ;;
    existing-ready)
        [[ "$NEXIAM_PG_EXPECTED_SYSTEM_IDENTIFIER" =~ ^[0-9]+$ ]] || fail 'Existing-ready state requires its owner-approved numeric system identifier.'
        ;;
    *) fail 'PostgreSQL state must be fresh-empty or existing-ready.' ;;
esac

for key in NEXIAM_PG_OWNER_SECRET NEXIAM_PG_RUNTIME_SECRET NEXIAM_PG_SERVER_CERT NEXIAM_PG_SERVER_KEY NEXIAM_PG_CA_CERT; do
    path="${manifest[$key]}"
    [[ "$path" == /* && -f "$path" && ! -L "$path" ]] || fail 'A required PostgreSQL secret/certificate path is absent, non-absolute, or a symlink.'
    resolved="$(realpath "$path")"
    case "$resolved" in
        "$source_root"/*) fail 'PostgreSQL secret/certificate files must be outside the source tree.' ;;
    esac
    file_owner="$(stat -c '%u' "$resolved")"
    file_mode="$(stat -c '%a' "$resolved")"
    case "$key" in
        NEXIAM_PG_OWNER_SECRET)
            [[ ( "$file_owner" == "$operator_uid" || "$file_owner" == 0 ) && ( "$file_mode" == 400 || "$file_mode" == 600 ) ]] || fail 'PostgreSQL owner password file owner or mode is unsafe.'
            ;;
        NEXIAM_PG_RUNTIME_SECRET|NEXIAM_PG_SERVER_KEY)
            [[ "$file_owner" == 70 && ( "$file_mode" == 400 || "$file_mode" == 600 ) ]] || fail 'PostgreSQL runtime password and private key must be UID-70 mode-0400/0600 files.'
            ;;
        NEXIAM_PG_SERVER_CERT|NEXIAM_PG_CA_CERT)
            file_mode_value=$((8#$file_mode))
            [[ "$file_owner" == "$operator_uid" || "$file_owner" == 0 || "$file_owner" == 70 ]] || fail 'PostgreSQL public certificate owner is unsafe.'
            (( (file_mode_value & 0022) == 0 )) || fail 'PostgreSQL public certificate permissions are unsafe.'
            ;;
    esac
    file_parent="$(dirname "$resolved")"
    file_parent_owner="$(stat -c '%u' "$file_parent")"
    file_parent_mode="$(stat -c '%a' "$file_parent")"
    file_parent_mode_value=$((8#$file_parent_mode))
    [[ "$file_parent_owner" == "$operator_uid" || "$file_parent_owner" == 0 ]] || fail 'PostgreSQL secret/certificate parent directory owner is unsafe.'
    (( (file_parent_mode_value & 0022) == 0 )) || fail 'PostgreSQL secret/certificate parent directory is unsafe.'
    export "$key=$resolved"
done
for path in "$compose_file" \
    "$source_root/docker/production-postgres-init.sh" \
    "$source_root/docker/production-postgres-entrypoint.sh" \
    "$source_root/docker/production-postgres-pg_hba.conf" \
    "$source_root/docker/production-postgres-health.sh"; do
    [[ -f "$path" && ! -L "$path" ]] || fail 'A pinned PostgreSQL Compose or support file is missing.'
done
hash_matches() {
    local path="$1" expected="$2" actual
    actual="$(sha256sum "$path" 2>/dev/null | cut -d ' ' -f1)" || return 1
    [[ "$actual" == "${expected,,}" ]]
}
hash_matches "$compose_file" "$NEXIAM_PG_COMPOSE_SHA256" || fail 'PostgreSQL Compose source differs from the owner-approved manifest.'
hash_matches "$source_root/docker/production-postgres-init.sh" "$NEXIAM_PG_INIT_SHA256" || fail 'PostgreSQL initializer differs from the owner-approved manifest.'
hash_matches "$source_root/docker/production-postgres-entrypoint.sh" "$NEXIAM_PG_ENTRYPOINT_SHA256" || fail 'PostgreSQL marker entrypoint differs from the owner-approved manifest.'
hash_matches "$source_root/docker/production-postgres-pg_hba.conf" "$NEXIAM_PG_HBA_SHA256" || fail 'PostgreSQL host-access rules differ from the owner-approved manifest.'
hash_matches "$source_root/docker/production-postgres-health.sh" "$NEXIAM_PG_HEALTH_SHA256" || fail 'PostgreSQL health check differs from the owner-approved manifest.'

actual_daemon_id="$(docker info --format '{{.ID}}' 2>/dev/null || true)"
[[ -n "$actual_daemon_id" && "$actual_daemon_id" == "$NEXIAM_PG_DOCKER_ID" ]] || fail 'Docker daemon identity does not match the owner-approved target.'
readonly postgres_image='postgres@sha256:57c72fd2a128e416c7fcc499958864df5301e940bca0a56f58fddf30ffc07777'
image_id="$(docker image inspect --format '{{.Id}}' "$postgres_image" 2>/dev/null || true)"
image_digests="$(docker image inspect --format '{{json .RepoDigests}}' "$postgres_image" 2>/dev/null || true)"
[[ "$image_id" == "$NEXIAM_PG_IMAGE_ID" && "$image_digests" == *"\"$postgres_image\""* ]] || fail 'Pinned PostgreSQL image is absent or does not match the owner-approved image identity.'

python3 - "$NEXIAM_PG_SUBNET" "$NEXIAM_PG_ADDRESS" "$NEXIAM_PG_GATEWAY" <<'PY' || fail 'PostgreSQL address, gateway, or subnet is inconsistent.'
import ipaddress
import sys
network = ipaddress.ip_network(sys.argv[1], strict=True)
address = ipaddress.ip_address(sys.argv[2])
gateway = ipaddress.ip_address(sys.argv[3])
first = network.network_address + 1
if network.version != 4 or address.version != network.version or gateway.version != network.version:
    raise SystemExit(1)
if address not in network or gateway not in network:
    raise SystemExit(1)
if address in {network.network_address, network.broadcast_address, gateway}:
    raise SystemExit(1)
if gateway != first:
    raise SystemExit(1)
PY
existing_network_subnets=()
while IFS= read -r network_id; do
    [[ -n "$network_id" ]] || continue
    existing_network_name="$(docker network inspect --format '{{.Name}}' "$network_id" 2>/dev/null)" || fail 'Docker network inventory changed during PostgreSQL preflight.'
    [[ "$existing_network_name" == "$NEXIAM_PG_NETWORK" ]] && continue
    read -r -a subnets <<< "$(docker network inspect --format '{{range .IPAM.Config}}{{.Subnet}} {{end}}' "$network_id" 2>/dev/null)" || fail 'Docker network inventory changed during PostgreSQL preflight.'
    existing_network_subnets+=("${subnets[@]}")
done < <(docker network ls --quiet)
python3 - "$NEXIAM_PG_SUBNET" "${existing_network_subnets[@]}" <<'PY' || fail 'PostgreSQL subnet overlaps another Docker network.'
import ipaddress
import sys
target = ipaddress.ip_network(sys.argv[1], strict=True)
for value in sys.argv[2:]:
    other = ipaddress.ip_network(value, strict=True)
    if target.version == other.version and target.overlaps(other):
        raise SystemExit(1)
PY

command="${1:-}"
case "$command" in
    config)
        [[ $# == 2 && "$2" == --quiet ]] || fail 'Only `config --quiet` is permitted; rendered Compose configuration can expose paths and secrets.'
        ;;
    up)
        [[ $# == 2 && "$2" == -d ]] || fail 'Only detached `up -d` is permitted for PostgreSQL.'
        ;;
    ps|stop)
        [[ $# == 1 ]] || fail 'Unexpected PostgreSQL Compose arguments.'
        ;;
    *) fail 'Allowed operations are config --quiet, up -d, ps, and stop.' ;;
esac

compose_args=(--project-name "$project_name" --env-file "$manifest_file" -f "$compose_file")
if ! docker compose "${compose_args[@]}" config --quiet >/dev/null 2>&1; then
    fail 'PostgreSQL Compose configuration failed; rendered settings are suppressed.'
fi

if [[ "$command" == up || "$command" == stop ]]; then
    volume_name="$NEXIAM_PG_VOLUME"
    volume_info="$(docker volume inspect --format '{{.Name}}|{{.Driver}}|{{.Mountpoint}}|{{json .Options}}|{{index .Labels "org.nexiam.production.pg-volume-id"}}' "$volume_name" 2>/dev/null || true)"
    IFS='|' read -r inspected_volume volume_driver volume_mountpoint volume_options volume_identity <<< "$volume_info"
    [[ "$inspected_volume" == "$volume_name" && "$volume_driver" == local ]] || fail 'PostgreSQL volume must be the exact local volume.'
    [[ "$volume_options" == null || "$volume_options" == '{}' ]] || fail 'PostgreSQL volume must have empty local-driver options.'
    [[ "$volume_mountpoint" == "$NEXIAM_PG_VOLUME_MOUNTPOINT" && "$volume_identity" == "$NEXIAM_PG_VOLUME_IDENTITY" && "$NEXIAM_PG_VOLUME_DRIVER" == local ]] || fail 'PostgreSQL volume source or owner-controlled identity differs.'
    all_volume_names="$(docker volume ls --quiet 2>/dev/null)" || fail 'Docker volume inventory could not be read.'
    while IFS= read -r other_volume; do
        [[ -n "$other_volume" && "$other_volume" != "$volume_name" ]] || continue
        other_info="$(docker volume inspect --format '{{.Driver}}|{{.Mountpoint}}|{{json .Options}}' "$other_volume" 2>/dev/null)" || fail 'Docker volume inventory changed during PostgreSQL preflight.'
        IFS='|' read -r other_driver other_mountpoint other_options <<< "$other_info"
        device_source="$(python3 -c 'import json,sys; options=json.loads(sys.argv[1]) or {}; print(options.get("device", ""))' "$other_options")" || fail 'Could not safely inspect Docker volume backing options.'
        if [[ -n "$device_source" ]]; then
            python3 - "$device_source" "$volume_mountpoint" <<'PY' || fail 'Another Docker volume aliases the approved PostgreSQL data source.'
import os
import sys
device = os.path.realpath(sys.argv[1])
target = os.path.realpath(sys.argv[2])
try:
    common = os.path.commonpath((device, target))
except ValueError:
    raise SystemExit(0)
raise SystemExit(1 if common == device or common == target else 0)
PY
        fi
    done <<< "$all_volume_names"

    network_names="$(docker network ls --format '{{.Name}}' 2>/dev/null)" || fail 'Docker network inventory could not be read.'
    network_exists=false
    while IFS= read -r existing_network_name; do
        [[ "$existing_network_name" == "$NEXIAM_PG_NETWORK" ]] && network_exists=true
    done <<< "$network_names"
    if [[ "$network_exists" == true ]]; then
        network_info="$(docker network inspect --format '{{.Name}}|{{.Driver}}|{{.Internal}}|{{index .Labels "org.nexiam.production.db-network-id"}}|{{len .IPAM.Config}}|{{range .IPAM.Config}}{{.Subnet}}|{{.Gateway}}{{end}}' "$NEXIAM_PG_NETWORK" 2>/dev/null)" || fail 'Dedicated PostgreSQL network disappeared during preflight.'
        expected_network_info="$NEXIAM_PG_NETWORK|bridge|true|$NEXIAM_PG_NETWORK_ID|1|$NEXIAM_PG_SUBNET|$NEXIAM_PG_GATEWAY"
        [[ "$network_info" == "$expected_network_info" ]] || fail 'Existing PostgreSQL network differs from the owner-approved internal network identity.'
    fi

    expected_service_image_id="$NEXIAM_PG_IMAGE_ID"
    expected_service_config_image="$postgres_image"
    expected_container_name="/${project_name}-production-postgres-1"
    container_ids="$(docker container ls --all --quiet --no-trunc 2>/dev/null)" || fail 'Docker container inventory could not be read.'
    own_service_count=0
    while IFS= read -r container_id; do
        [[ -n "$container_id" ]] || continue
        if ! info="$(docker inspect --format '{{.Name}}|{{index .Config.Labels "com.docker.compose.project"}}|{{index .Config.Labels "com.docker.compose.service"}}|{{.Image}}|{{.Config.Image}}|{{range .Mounts}}{{if eq .Type "volume"}}{{.Name}}@{{.Destination}};{{end}}{{end}}|{{json .HostConfig.PortBindings}}|{{range $name,$net := .NetworkSettings.Networks}}{{$name}}={{$net.IPAddress}};{{end}}|{{.State.Running}}|{{.HostConfig.NetworkMode}}' "$container_id" 2>/dev/null)" || [[ -z "$info" ]]; then
            fail 'Docker container inventory changed during PostgreSQL preflight.'
        fi
        IFS='|' read -r container_name container_project container_service container_image container_config_image container_mounts container_ports container_networks container_running container_network_mode <<< "$info"
        mounts_json="$(docker inspect --format '{{json .Mounts}}' "$container_id" 2>/dev/null)" || fail 'Docker container inventory changed during PostgreSQL preflight.'
        target_volume_use="$(python3 -c '
import json
import os
import sys
volume_name, volume_mountpoint, encoded_mounts = sys.argv[1:]
mounts = json.loads(encoded_mounts)
if not isinstance(mounts, list):
    raise SystemExit(2)
target = os.path.realpath(volume_mountpoint)
uses_target = False
for mount in mounts:
    if mount.get("Type") == "volume" and mount.get("Name") == volume_name:
        uses_target = True
    elif mount.get("Type") == "bind":
        source = os.path.realpath(mount.get("Source", ""))
        try:
            common = os.path.commonpath((source, target))
        except ValueError:
            continue
        if common == source or common == target:
            uses_target = True
print("yes" if uses_target else "no")
' "$volume_name" "$NEXIAM_PG_VOLUME_MOUNTPOINT" "$mounts_json")" || fail 'Could not safely inspect Docker container mounts.'
        uses_target_volume=false
        [[ "$target_volume_use" == yes ]] && uses_target_volume=true
        is_own_service=false
        [[ "$container_project" == "$project_name" && "$container_service" == production-postgres ]] && is_own_service=true
        if [[ "$container_name" == "$expected_container_name" && "$is_own_service" != true ]]; then
            fail 'A foreign container occupies the dedicated PostgreSQL service name.'
        fi
        if [[ "$uses_target_volume" == true && "$is_own_service" != true ]]; then
            fail 'A foreign or stopped container consumes the dedicated PostgreSQL volume.'
        fi
        if [[ "$is_own_service" == true ]]; then
            own_service_count=$((own_service_count + 1))
            [[ "$uses_target_volume" == true && "$container_image" == "$expected_service_image_id" && "$container_config_image" == "$expected_service_config_image" ]] || fail 'Existing PostgreSQL service does not match the pinned project, volume, and image.'
            [[ "$container_ports" == null || "$container_ports" == '{}' ]] || fail 'Existing PostgreSQL service has a host-published port.'
            if [[ "$container_running" == true ]]; then
                [[ "$container_networks" == "$NEXIAM_PG_NETWORK=$NEXIAM_PG_ADDRESS;" ]] || fail 'Running PostgreSQL service has an unexpected database-network address or attachment.'
            fi
        fi
        if [[ "$container_networks" == *"$NEXIAM_PG_NETWORK="* ]]; then
            if [[ "$is_own_service" != true && "$container_project" != nexiam-icat-production ]]; then
                fail 'A foreign container is attached to the dedicated PostgreSQL network.'
            fi
            if [[ "$container_project" == nexiam-icat-production && "$container_service" != php-fpm && "$container_service" != queue && "$container_service" != scheduler && "$container_service" != cmi-preparation-worker ]]; then
                fail 'An unexpected application service is attached to the dedicated PostgreSQL network.'
            fi
        fi
    done <<< "$container_ids"
    (( own_service_count <= 1 )) || fail 'Multiple PostgreSQL service containers exist for the dedicated project.'

    if [[ "$command" == up ]]; then
    cert_probe_php=$(cat <<'PHP'
if (!extension_loaded('openssl')) { exit(2); }
$paths = [
    'owner' => '/run/nexiam/owner-password',
    'runtime' => '/run/nexiam/runtime-password',
    'cert' => '/run/nexiam/server-cert',
    'key' => '/run/nexiam/server-key',
    'ca' => '/run/nexiam/ca-cert',
];
$hashKeys = [
    'owner' => 'NEXIAM_PG_OWNER_SECRET_SHA256',
    'runtime' => 'NEXIAM_PG_RUNTIME_SECRET_SHA256',
    'cert' => 'NEXIAM_PG_SERVER_CERT_SHA256',
    'key' => 'NEXIAM_PG_SERVER_KEY_SHA256',
    'ca' => 'NEXIAM_PG_CA_CERT_SHA256',
];
$contents = [];
foreach ($paths as $name => $path) {
    $contents[$name] = @file_get_contents($path);
    if (!is_string($contents[$name]) || hash('sha256', $contents[$name]) !== getenv($hashKeys[$name])) { exit(3); }
}
if ($contents['owner'] === '') { exit(4); }
$runtimePassword = trim($contents['runtime']);
if (!preg_match('/^[A-Za-z0-9_-]{43}$/D', $runtimePassword)) { exit(5); }
$ca = @openssl_x509_read($contents['ca']);
$server = @openssl_x509_read($contents['cert']);
$key = @openssl_pkey_get_private($contents['key'], '');
if ($ca === false || $server === false || $key === false) { exit(6); }
$caDetails = openssl_x509_parse($ca);
$serverDetails = openssl_x509_parse($server);
$constraints = $caDetails['extensions']['basicConstraints'] ?? '';
if (!str_contains($constraints, 'CA:TRUE')) { exit(7); }
if (($caDetails['validFrom_time_t'] ?? 0) > time() || ($caDetails['validTo_time_t'] ?? 0) < time()
    || ($serverDetails['validFrom_time_t'] ?? 0) > time() || ($serverDetails['validTo_time_t'] ?? 0) < time()) { exit(8); }
        $actualSans = array_map('trim', explode(',', $serverDetails['extensions']['subjectAltName'] ?? ''));
        $expectedSans = ['DNS:production-postgres', 'IP Address:'.getenv('NEXIAM_PG_ADDRESS')];
        sort($actualSans);
        sort($expectedSans);
        if ($actualSans !== $expectedSans) { exit(9); }
$purpose = openssl_x509_checkpurpose($server, X509_PURPOSE_SSL_SERVER, [$paths['ca']]);
if ($purpose !== true && $purpose !== 1) { exit(10); }
if (!openssl_x509_check_private_key($server, $key)) { exit(11); }
PHP
)
    cert_helper_id="$(docker image inspect --format '{{.Id}}' "$cert_helper_image" 2>/dev/null || true)"
    cert_helper_digests="$(docker image inspect --format '{{json .RepoDigests}}' "$cert_helper_image" 2>/dev/null || true)"
    [[ "$cert_helper_id" == "$NEXIAM_PG_CERT_HELPER_IMAGE_ID" && "$cert_helper_digests" == *"@sha256:d06de9c7eb5a70c808ed049577ec9df0e55addb56bceb5e5931d239cd8a6ce28"* ]] || fail 'Pinned PostgreSQL certificate-helper image is absent or does not match its reviewed identity.'
    if ! docker run --rm --network none --read-only --user 0:0 --cap-drop ALL --cap-add DAC_OVERRIDE --tmpfs /tmp:size=16m,noexec,nosuid \
        --mount "type=bind,source=$NEXIAM_PG_OWNER_SECRET,target=/run/nexiam/owner-password,readonly" \
        --mount "type=bind,source=$NEXIAM_PG_RUNTIME_SECRET,target=/run/nexiam/runtime-password,readonly" \
        --mount "type=bind,source=$NEXIAM_PG_SERVER_CERT,target=/run/nexiam/server-cert,readonly" \
        --mount "type=bind,source=$NEXIAM_PG_SERVER_KEY,target=/run/nexiam/server-key,readonly" \
        --mount "type=bind,source=$NEXIAM_PG_CA_CERT,target=/run/nexiam/ca-cert,readonly" \
        --env-file "$manifest_file" --entrypoint php "$cert_helper_image" -d display_errors=0 -r "$cert_probe_php" >/dev/null 2>&1; then
        fail 'PostgreSQL secret/certificate identities, CA, SAN, or server key-pair validation failed.'
    fi
    if ! docker run --rm --network none --read-only --user 70:70 \
        --mount "type=bind,source=$NEXIAM_PG_RUNTIME_SECRET,target=/run/nexiam/runtime-password,readonly" \
        --mount "type=bind,source=$NEXIAM_PG_SERVER_CERT,target=/run/nexiam/server-cert,readonly" \
        --mount "type=bind,source=$NEXIAM_PG_SERVER_KEY,target=/run/nexiam/server-key,readonly" \
        --mount "type=bind,source=$NEXIAM_PG_CA_CERT,target=/run/nexiam/ca-cert,readonly" \
        --entrypoint sh "$postgres_image" -ec 'test -r /run/nexiam/runtime-password && test -r /run/nexiam/server-cert && test -r /run/nexiam/server-key && test -r /run/nexiam/ca-cert' \
        >/dev/null 2>&1; then
        fail 'PostgreSQL UID 70 cannot read its runtime secret, TLS certificate/key, or private CA.'
    fi
    if ! docker run --rm --network none --read-only --user 1000:1000 \
        --mount "type=bind,source=$NEXIAM_PG_CA_CERT,target=/run/nexiam/ca-cert,readonly" \
        --entrypoint sh "$postgres_image" -ec 'test -r /run/nexiam/ca-cert' \
        >/dev/null 2>&1; then
        fail 'Application UID 1000 cannot read the private PostgreSQL CA certificate.'
    fi

    volume_probe=$(cat <<'SH'
set -eu
pgdata=/var/lib/postgresql/data
if [ "$NEXIAM_PG_STATE" = fresh-empty ]; then
    listing="$(find "$pgdata" -mindepth 1 -maxdepth 1 -print)" || exit 1
    [ -z "$listing" ]
    exit
fi
[ -f "$pgdata/PG_VERSION" ]
marker="$pgdata/.nexiam-bootstrap-complete"
[ -f "$marker" ] && [ ! -L "$marker" ]
{
    IFS= read -r marker_version
    IFS= read -r marker_target
    IFS= read -r marker_identifier
} < "$marker"
if IFS= read -r marker_extra; then exit 1; fi
[ "$marker_version" = nexiam-postgres-v1 ]
[ "$marker_target" = "$NEXIAM_PG_TARGET_ID" ]
[ "$marker_identifier" = "$NEXIAM_PG_EXPECTED_SYSTEM_IDENTIFIER" ]
actual_identifier=$(pg_controldata "$pgdata" | awk -F: '/Database system identifier:/ {gsub(/[[:space:]]/, "", $2); print $2; exit}')
[ "$actual_identifier" = "$NEXIAM_PG_EXPECTED_SYSTEM_IDENTIFIER" ]
SH
)
    if ! docker run --rm --network none --read-only --user 70:70 \
        --mount "type=volume,source=$volume_name,target=/var/lib/postgresql/data,readonly" \
        --env-file "$manifest_file" --entrypoint sh "$postgres_image" -ec "$volume_probe" >/dev/null 2>&1; then
        fail 'PostgreSQL volume is partial, foreign, nonempty for fresh-empty state, or has a mismatched ready marker/system identifier.'
    fi
fi
fi

compose_args=(--project-name "$project_name" --env-file "$manifest_file" -f "$compose_file")
if ! docker compose "${compose_args[@]}" config --quiet >/dev/null 2>&1; then
    fail 'PostgreSQL Compose configuration failed; rendered settings are suppressed.'
fi

case "$command" in
    config)
        docker compose "${compose_args[@]}" config --quiet
        ;;
    up)
        docker compose "${compose_args[@]}" up -d production-postgres
        ;;
    ps)
        docker compose "${compose_args[@]}" ps production-postgres
        ;;
    stop)
        docker compose "${compose_args[@]}" stop production-postgres
        ;;
esac
