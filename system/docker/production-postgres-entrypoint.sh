#!/bin/sh
set -eu

: "${PGDATA:=/var/lib/postgresql/data}"
: "${NEXIAM_PG_TARGET_ID:?Set the reviewed PostgreSQL target identity}"
[ "${#NEXIAM_PG_TARGET_ID}" -eq 32 ] || { echo 'Invalid PostgreSQL target identity.' >&2; exit 1; }
case "$NEXIAM_PG_TARGET_ID" in
    *[!0-9a-f]*) echo 'Invalid PostgreSQL target identity.' >&2; exit 1 ;;
esac
marker="$PGDATA/.nexiam-bootstrap-complete"
if [ -e "$PGDATA/PG_VERSION" ]; then
    if [ ! -f "$marker" ] || [ -L "$marker" ]; then
        echo 'PostgreSQL initialization is incomplete; an explicit offline recovery is required.' >&2
        exit 1
    fi
    {
        IFS= read -r marker_version
        IFS= read -r marker_target
        IFS= read -r marker_identifier
    } < "$marker"
    case "$marker_identifier" in
        ''|*[!0-9]*) echo 'Invalid PostgreSQL bootstrap marker.' >&2; exit 1 ;;
    esac
    [ "$marker_version" = 'nexiam-postgres-v1' ] || { echo 'Unsupported PostgreSQL bootstrap marker.' >&2; exit 1; }
    [ "$marker_target" = "$NEXIAM_PG_TARGET_ID" ] || { echo 'PostgreSQL volume belongs to another target.' >&2; exit 1; }
    actual_identifier=$(pg_controldata "$PGDATA" | grep '^Database system identifier:' | cut -d: -f2 | tr -d '[:space:]')
    [ "$marker_identifier" = "$actual_identifier" ] || { echo 'PostgreSQL cluster identity does not match its bootstrap marker.' >&2; exit 1; }
fi

exec /usr/local/bin/docker-entrypoint.sh "$@"
