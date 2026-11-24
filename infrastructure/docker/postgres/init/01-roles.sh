
#!/bin/sh

set -eu

# 1. Create database roles

psql -v ON_ERROR_STOP=1 \
    -U "$POSTGRES_USER" \
    -d postgres \
    -v "app_pw=$DB_APP_PASSWORD" \
    -v "migrator_pw=$DB_MIGRATOR_PASSWORD" <<'SQL'

SELECT format(
    'CREATE ROLE animalhub_migrator
     LOGIN PASSWORD %L
     NOSUPERUSER NOBYPASSRLS',
    :'migrator_pw'
) \gexec

SELECT format(
    'CREATE ROLE animalhub_app
     LOGIN PASSWORD %L
     NOSUPERUSER NOBYPASSRLS',
    :'app_pw'
) \gexec

SQL

# 2. Create the test database

createdb \
    -U "$POSTGRES_USER" \
    -O animalhub_migrator \
    "${POSTGRES_DB}_test"

# 3. Configure permissions for both databases

for DB_NAME in "$POSTGRES_DB" "${POSTGRES_DB}_test"; do

    psql -v ON_ERROR_STOP=1 \
        -U "$POSTGRES_USER" \
        -d "$DB_NAME" \
        -v "db_name=$DB_NAME" <<'SQL'

ALTER DATABASE :"db_name"
    OWNER TO animalhub_migrator;

REVOKE CONNECT ON DATABASE :"db_name"
    FROM PUBLIC;

GRANT CONNECT ON DATABASE :"db_name"
    TO animalhub_app;

ALTER SCHEMA public OWNER TO animalhub_migrator;

GRANT USAGE ON SCHEMA public
    TO animalhub_app;

ALTER DEFAULT PRIVILEGES
    FOR ROLE animalhub_migrator
    IN SCHEMA public
    GRANT SELECT, INSERT, UPDATE, DELETE
    ON TABLES TO animalhub_app;

ALTER DEFAULT PRIVILEGES
    FOR ROLE animalhub_migrator
    IN SCHEMA public
    GRANT USAGE, SELECT
    ON SEQUENCES TO animalhub_app;

SQL

done

echo "AnimalHub PostgreSQL initialization completed."
