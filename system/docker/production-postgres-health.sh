#!/bin/sh
set -eu

[ -r /run/secrets/postgres_runtime_password ] || exit 1
IFS= read -r PGPASSWORD < /run/secrets/postgres_runtime_password || [ -n "$PGPASSWORD" ]
export PGPASSWORD
export PGSSLMODE=verify-full
export PGSSLROOTCERT=/run/secrets/postgres_ca_cert

result=$(psql -h production-postgres -U nexiam_app -d nexiam_fresh_domain_20261113 -Atq -v ON_ERROR_STOP=1 -c "SELECT CASE WHEN current_user = 'nexiam_app' AND current_database() = 'nexiam_fresh_domain_20261113' AND (SELECT ssl FROM pg_stat_ssl WHERE pid = pg_backend_pid()) AND EXISTS (SELECT 1 FROM pg_roles WHERE rolname = current_user AND rolcanlogin AND NOT rolsuper AND NOT rolcreatedb AND NOT rolcreaterole AND NOT rolreplication AND NOT rolbypassrls) AND NOT has_database_privilege(current_user, current_database(), 'CREATE') AND NOT has_schema_privilege(current_user, 'public', 'CREATE') THEN 1 ELSE 0 END" 2>/dev/null) || exit 1
[ "$result" = 1 ]
