#!/bin/sh
set -eu

: "${DB_APP_USERNAME:?Set DB_APP_USERNAME in .env}"
: "${DB_APP_PASSWORD:?Set a separate DB_APP_PASSWORD in .env}"

if [ "$DB_APP_USERNAME" = "$POSTGRES_USER" ]; then
  echo "DB_APP_USERNAME must differ from the PostgreSQL bootstrap user." >&2
  exit 1
fi

psql --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" --set=ON_ERROR_STOP=1 <<'SQL'
\getenv db_name POSTGRES_DB
\getenv app_user DB_APP_USERNAME
\getenv app_password DB_APP_PASSWORD

SELECT 'CREATE ROLE sad_owner NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT NOREPLICATION'
WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sad_owner')\gexec

SELECT 'CREATE ROLE sad_runtime NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT NOREPLICATION'
WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sad_runtime')\gexec

ALTER ROLE sad_owner WITH NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT NOREPLICATION;
ALTER ROLE sad_runtime WITH NOLOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION;

GRANT CONNECT ON DATABASE :"db_name" TO sad_runtime;

ALTER SCHEMA public OWNER TO sad_owner;
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO sad_runtime;

GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO sad_runtime;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO sad_runtime;
GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA public TO sad_runtime;

ALTER DEFAULT PRIVILEGES FOR ROLE sad_owner IN SCHEMA public
  GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO sad_runtime;
ALTER DEFAULT PRIVILEGES FOR ROLE sad_owner IN SCHEMA public
  GRANT USAGE, SELECT ON SEQUENCES TO sad_runtime;
ALTER DEFAULT PRIVILEGES FOR ROLE sad_owner IN SCHEMA public
  GRANT EXECUTE ON FUNCTIONS TO sad_runtime;

SELECT format('CREATE ROLE %I LOGIN PASSWORD %L INHERIT NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION', :'app_user', :'app_password')
WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = :'app_user')\gexec

SELECT format('ALTER ROLE %I WITH LOGIN PASSWORD %L INHERIT NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION', :'app_user', :'app_password')\gexec

GRANT sad_runtime TO :"app_user";

DO $$
DECLARE obj RECORD;
BEGIN
  FOR obj IN SELECT tablename AS object_name FROM pg_tables WHERE schemaname = 'public' LOOP
    EXECUTE format('ALTER TABLE public.%I OWNER TO sad_owner', obj.object_name);
  END LOOP;
  FOR obj IN SELECT sequencename AS object_name FROM pg_sequences WHERE schemaname = 'public' LOOP
    EXECUTE format('ALTER SEQUENCE public.%I OWNER TO sad_owner', obj.object_name);
  END LOOP;
  FOR obj IN
    SELECT p.proname AS object_name, pg_get_function_identity_arguments(p.oid) AS identity_args
    FROM pg_proc p JOIN pg_namespace n ON n.oid = p.pronamespace
    WHERE n.nspname = 'public' AND p.prokind = 'f'
  LOOP
    EXECUTE format('ALTER FUNCTION public.%I(%s) OWNER TO sad_owner', obj.object_name, obj.identity_args);
  END LOOP;
END
$$;
SQL