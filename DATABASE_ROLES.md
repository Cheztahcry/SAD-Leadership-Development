# PostgreSQL database roles

- `sad_owner` is a non-login owner for the schema objects and routines.
- `sad_runtime` is a non-login privilege group with `SELECT` on application data tables and `EXECUTE` on routines. It cannot write tables directly and has no direct access to `admin`.
- `DB_APP_USERNAME` (default `sad_app`) is the web login and inherits `sad_runtime`. Set a separate strong `DB_APP_PASSWORD` in the ignored `.env` file; it must differ from the bootstrap `DB_PASSWORD`.

Docker provisions the roles before `init.sql`. Mutating routines run as `sad_owner` with a fixed search path. Enrollment student creation also uses a stored routine.

PostgreSQL runs init files only when its data directory is empty. For an existing volume, set the app credentials, run `docker-init/00-create-roles.sh` inside the database container, then apply `init.sql` using the bootstrap user. The role script transfers existing public tables, sequences, and functions to `sad_owner`; it does not delete data.
