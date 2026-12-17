#!/bin/sh
set -eu

if [ "${POSTGRES_USER:-}" != 'nexiam_owner' ] || [ "${POSTGRES_DB:-}" != 'nexiam_fresh_domain_20261113' ]; then
    echo 'Refusing unexpected PostgreSQL initialization target.' >&2
    exit 1
fi

psql --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" --set ON_ERROR_STOP=1 <<'SQL'
BEGIN;
DO $bootstrap$
DECLARE
    runtime_password text;
BEGIN
    runtime_password := btrim(pg_read_file('/run/secrets/postgres_runtime_password', 0, 256), E' \t\n\r');
    IF runtime_password !~ '^[A-Za-z0-9_-]{43}$' THEN
        RAISE EXCEPTION 'Invalid runtime secret format';
    END IF;
    EXECUTE format('CREATE ROLE nexiam_app LOGIN PASSWORD %L NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS', runtime_password);
EXCEPTION WHEN OTHERS THEN
    RAISE EXCEPTION 'Dedicated application-role initialization failed';
END
$bootstrap$;
REVOKE CONNECT ON DATABASE postgres FROM PUBLIC;
REVOKE CONNECT ON DATABASE template1 FROM PUBLIC;
REVOKE CONNECT ON DATABASE nexiam_fresh_domain_20261113 FROM PUBLIC;
GRANT CONNECT ON DATABASE nexiam_fresh_domain_20261113 TO nexiam_app;
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO nexiam_app;
ALTER DEFAULT PRIVILEGES FOR ROLE nexiam_owner IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO nexiam_app;
ALTER DEFAULT PRIVILEGES FOR ROLE nexiam_owner IN SCHEMA public GRANT USAGE, SELECT, UPDATE ON SEQUENCES TO nexiam_app;
COMMIT;
SQL

system_identifier=$(psql --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" --set ON_ERROR_STOP=1 -Atqc 'SELECT system_identifier FROM pg_control_system()')
case "$system_identifier" in
    ''|*[!0-9]*) echo 'Could not verify PostgreSQL system identity.' >&2; exit 1 ;;
esac
umask 077
temporary_marker="$PGDATA/.nexiam-bootstrap-complete.tmp"
final_marker="$PGDATA/.nexiam-bootstrap-complete"
( set -C; printf 'nexiam-postgres-v1\n%s\n%s\n' "$NEXIAM_PG_TARGET_ID" "$system_identifier" > "$temporary_marker" )
sync -f "$temporary_marker"
ln "$temporary_marker" "$final_marker"
rm "$temporary_marker"
sync -f "$PGDATA"
