#!/bin/sh
set -eu

psql --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" --set ON_ERROR_STOP=1 <<'SQL'
\getenv app_password DB_PASSWORD
CREATE ROLE maintora LOGIN PASSWORD :'app_password';
ALTER DATABASE maintora OWNER TO maintora;
SQL
