# Shared functions for configure-plunk-smtp.sh and configure-google-oauth.sh.
# Source this file; it deliberately never enables shell tracing.

nexiam_env_value() {
    local file="$1" key="$2" line value

    while IFS= read -r line || [[ -n "$line" ]]; do
        if [[ "$line" == "$key="* ]]; then
            value="${line#*=}"
            if (( ${#value} >= 2 )); then
                if [[ "${value:0:1}" == '"' && "${value: -1}" == '"' ]]; then
                    value="${value:1:${#value}-2}"
                elif [[ "${value:0:1}" == "'" && "${value: -1}" == "'" ]]; then
                    value="${value:1:${#value}-2}"
                fi
            fi
            printf '%s' "$value"
            return 0
        fi
    done < "$file"

    return 1
}

nexiam_env_has_key() {
    local file="$1" key="$2" line

    while IFS= read -r line || [[ -n "$line" ]]; do
        [[ "$line" == "$key="* ]] && return 0
    done < "$file"

    return 1
}

nexiam_env_quote() {
    local value="$1"

    [[ "$value" != *$'\n'* && "$value" != *$'\r'* ]] || return 1
    value="${value//\\/\\\\}"
    value="${value//\"/\\\"}"
    value="${value//\$/\\\$}"
    printf '"%s"' "$value"
}

nexiam_validate_env_target() {
    local target="$1"

    [[ -f "$target" && ! -L "$target" && -O "$target" && -w "$target" ]] || {
        printf '%s\n' "Target '$target' must be an existing writable regular file owned by you, not a symlink." >&2
        return 1
    }
}

nexiam_find_live_deployment() {
    local system_dir="$1"
    local container_id config_files project_dir project_name app_url candidate candidate_url
    local -a app_containers=() matching_envs=() compose_files=() deployment_candidates=()
    local matching_containers=0

    NEXIAM_LIVE_FOUND=0
    NEXIAM_LIVE_APP_URL=''
    NEXIAM_LIVE_PROJECT=''
    NEXIAM_LIVE_PROJECT_DIR=''
    NEXIAM_LIVE_DEPLOYMENT_ENV=''
    NEXIAM_LIVE_OMR_ENV=''
    NEXIAM_LIVE_COMPOSE_FILES=()

    command -v docker >/dev/null 2>&1 || return 0
    mapfile -t app_containers < <(docker ps -q --filter 'label=com.docker.compose.service=app' 2>/dev/null || true)

    for container_id in "${app_containers[@]}"; do
        config_files="$(docker inspect --format '{{index .Config.Labels "com.docker.compose.project.config_files"}}' "$container_id" 2>/dev/null || true)"
        [[ ",$config_files," == *",$system_dir/compose.document-demo.yaml,"* ]] || continue

        project_dir="$(docker inspect --format '{{index .Config.Labels "com.docker.compose.project.working_dir"}}' "$container_id" 2>/dev/null || true)"
        [[ "$project_dir" == "$system_dir" ]] || continue

        project_name="$(docker inspect --format '{{index .Config.Labels "com.docker.compose.project"}}' "$container_id" 2>/dev/null || true)"
        app_url="$(docker exec "$container_id" printenv APP_URL 2>/dev/null || true)"
        [[ -n "$project_name" && -n "$app_url" ]] || continue

        matching_envs=()
        shopt -s nullglob
        deployment_candidates=("$system_dir"/storage/app/private/*/deployment.env)
        shopt -u nullglob
        for candidate in "${deployment_candidates[@]}"; do
            [[ -f "$candidate" && ! -L "$candidate" ]] || continue
            candidate_url="$(nexiam_env_value "$candidate" DOCUMENT_DEMO_APP_URL 2>/dev/null || true)"
            [[ "$candidate_url" == "$app_url" ]] && matching_envs+=("$candidate")
        done

        if (( ${#matching_envs[@]} != 1 )); then
            printf '%s\n' 'Cannot uniquely match the running document-demo app to its protected deployment.env; no settings were changed.' >&2
            return 1
        fi

        (( matching_containers += 1 ))
        if (( matching_containers > 1 )); then
            printf '%s\n' 'Multiple live document-demo app containers match this installation; refusing an ambiguous apply.' >&2
            return 1
        fi

        IFS=',' read -r -a compose_files <<< "$config_files"
        for candidate in "${compose_files[@]}"; do
            [[ -f "$candidate" ]] || {
                printf '%s\n' "Active Compose input '$candidate' is missing; no settings were changed." >&2
                return 1
            }
        done

        NEXIAM_LIVE_FOUND=1
        NEXIAM_LIVE_APP_URL="$app_url"
        NEXIAM_LIVE_PROJECT="$project_name"
        NEXIAM_LIVE_PROJECT_DIR="$project_dir"
        NEXIAM_LIVE_DEPLOYMENT_ENV="${matching_envs[0]}"
        NEXIAM_LIVE_OMR_ENV="$(dirname -- "${matching_envs[0]}")/omr-runtime.env"
        NEXIAM_LIVE_COMPOSE_FILES=("${compose_files[@]}")
    done
}

nexiam_service_is_configured() {
    local services="$1" wanted="$2" service

    while IFS= read -r service; do
        [[ "$service" == "$wanted" ]] && return 0
    done <<< "$services"

    return 1
}

nexiam_configure_live_provider_env() {
    local system_dir="$1" env_target="$2" service_list="$3"
    shift 3

    local lock_fd lock_file temp_file line line_key skip key value encoded index
    local env_file env_target_index=-1 later_index=0 service_output
    local -a pairs=("$@") keys=() compose_env_files=() compose_command=() service_names=()

    (( ${#pairs[@]} > 0 && ${#pairs[@]} % 2 == 0 )) || {
        printf '%s\n' 'Invalid provider setting list; no changes were written.' >&2
        return 1
    }
    nexiam_validate_env_target "$env_target" || return 1

    for ((index = 0; index < ${#pairs[@]}; index += 2)); do
        keys+=("${pairs[index]}")
        [[ "${pairs[index]}" =~ ^[A-Z][A-Z0-9_]*$ ]] || {
            printf '%s\n' 'Invalid environment key; no changes were written.' >&2
            return 1
        }
        [[ "${pairs[index + 1]}" != *$'\n'* && "${pairs[index + 1]}" != *$'\r'* ]] || {
            printf '%s\n' 'Environment values must be single-line; no changes were written.' >&2
            return 1
        }
    done

    umask 077
    lock_file="${env_target}.nexiam-provider-config.lock"
    exec {lock_fd}>"$lock_file"
    flock -x "$lock_fd"

    nexiam_find_live_deployment "$system_dir" || return 1

    if (( NEXIAM_LIVE_FOUND == 1 )); then
        [[ -f "$system_dir/.env" && -r "$system_dir/.env" ]] || {
            printf '%s\n' 'The live Compose base environment file is missing; no settings were changed.' >&2
            return 1
        }

        compose_env_files=("$system_dir/.env" "$NEXIAM_LIVE_DEPLOYMENT_ENV")
        [[ -f "$NEXIAM_LIVE_OMR_ENV" ]] && compose_env_files+=("$NEXIAM_LIVE_OMR_ENV")
        for env_file in "${compose_env_files[@]}"; do
            [[ -r "$env_file" && -f "$env_file" ]] || {
                printf '%s\n' "A live Compose environment layer is unavailable; no settings were changed." >&2
                return 1
            }
        done

        for ((index = 0; index < ${#compose_env_files[@]}; index++)); do
            [[ "${compose_env_files[index]}" == "$env_target" ]] && env_target_index="$index"
        done
        if (( env_target_index < 0 )); then
            compose_env_files+=("$env_target")
            env_target_index=$((${#compose_env_files[@]} - 1))
        fi

        for ((later_index = env_target_index + 1; later_index < ${#compose_env_files[@]}; later_index++)); do
            env_file="${compose_env_files[later_index]}"
            for key in "${keys[@]}"; do
                if nexiam_env_has_key "$env_file" "$key"; then
                    printf '%s\n' "'$key' is overridden by a later Compose environment layer; refusing a misleading update." >&2
                    return 1
                fi
            done
        done

        compose_command=(docker compose --project-directory "$NEXIAM_LIVE_PROJECT_DIR" --project-name "$NEXIAM_LIVE_PROJECT")
        for env_file in "${compose_env_files[@]}"; do
            compose_command+=(--env-file "$env_file")
        done
        for env_file in "${NEXIAM_LIVE_COMPOSE_FILES[@]}"; do
            compose_command+=(-f "$env_file")
        done

        read -r -a service_names <<< "$service_list"
        for key in "${service_names[@]}"; do
            [[ "$key" =~ ^[a-z0-9-]+$ ]] || {
                printf '%s\n' 'Invalid service target; no settings were changed.' >&2
                return 1
            }
        done
        service_output="$("${compose_command[@]}" --profile incumbent-queue config --services)" || {
            printf '%s\n' 'Compose validation failed; no settings were changed.' >&2
            return 1
        }
        for key in "${service_names[@]}"; do
            nexiam_service_is_configured "$service_output" "$key" || {
                printf '%s\n' "Live Compose service '$key' is unavailable; no settings were changed." >&2
                return 1
            }
        done
    fi

    temp_file="$(mktemp "$(dirname -- "$env_target")/.nexiam-provider.XXXXXX")" || return 1
    while IFS= read -r line || [[ -n "$line" ]]; do
        line_key="${line%%=*}"
        skip=0
        for key in "${keys[@]}"; do
            if [[ "$line_key" == "$key" ]]; then
                skip=1
                break
            fi
        done
        if (( skip == 0 )); then
            printf '%s\n' "$line" >> "$temp_file"
        fi
    done < "$env_target"

    for ((index = 0; index < ${#pairs[@]}; index += 2)); do
        key="${pairs[index]}"
        value="${pairs[index + 1]}"
        encoded="$(nexiam_env_quote "$value")" || {
            rm -f -- "$temp_file"
            printf '%s\n' 'Could not encode an environment value; no settings were changed.' >&2
            return 1
        }
        printf '%s=%s\n' "$key" "$encoded" >> "$temp_file"
    done

    chmod 600 "$temp_file"
    mv -f -- "$temp_file" "$env_target"
    printf 'Saved %s provider settings to %s.\n' "$(( ${#pairs[@]} / 2 ))" "$env_target"

    if (( NEXIAM_LIVE_FOUND == 0 )); then
        printf '%s\n' 'No matching live document-demo app was found; Docker was not changed.'
        return 0
    fi

    printf 'Applying to live Compose project %s (%s).\n' "$NEXIAM_LIVE_PROJECT" "$service_list"
    "${compose_command[@]}" --profile incumbent-queue up -d --no-deps --no-build --pull never --force-recreate "${service_names[@]}"
}
