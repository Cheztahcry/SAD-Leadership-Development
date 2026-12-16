#!/bin/sh
set -e

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<-EOSQL
    GRANT CONNECT ON DATABASE ${POSTGRES_DB} TO sad_runtime, ${DB_APP_USERNAME:-sad_app};
    GRANT USAGE ON SCHEMA public TO sad_runtime, ${DB_APP_USERNAME:-sad_app};
    GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO sad_runtime, ${DB_APP_USERNAME:-sad_app};
    GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO sad_runtime, ${DB_APP_USERNAME:-sad_app};
    GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA public TO sad_runtime, ${DB_APP_USERNAME:-sad_app};
    GRANT EXECUTE ON ALL PROCEDURES IN SCHEMA public TO sad_runtime, ${DB_APP_USERNAME:-sad_app};
EOSQL