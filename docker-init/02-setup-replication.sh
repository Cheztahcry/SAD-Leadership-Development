#!/bin/bash
set -e

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<-EOSQL
    ALTER SYSTEM SET wal_level = replica;
    ALTER SYSTEM SET max_wal_senders = 10;
    ALTER SYSTEM SET max_replication_slots = 10;
    ALTER SYSTEM SET hot_standby = on;
    DO \$\$
    BEGIN
        IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'replicator') THEN
            CREATE ROLE replicator WITH REPLICATION LOGIN PASSWORD '${REPLICATOR_PASSWORD:-repl_pass}';
        END IF;
    END
    \$\$;
EOSQL

cat >> "$PGDATA/pg_hba.conf" <<EOF
host replication replicator 100.64.0.0/10 scram-sha-256
host replication replicator 172.16.0.0/12 scram-sha-256
host all all 100.64.0.0/10 scram-sha-256
host all all 172.16.0.0/12 scram-sha-256
EOF