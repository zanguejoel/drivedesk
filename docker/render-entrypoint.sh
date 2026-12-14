#!/bin/sh
# Render demo start-up: fresh SQLite database, seeded, then serve on $PORT.
set -e

# Render sets RENDER_EXTERNAL_HOSTNAME (e.g. drivedesk-demo.onrender.com).
HOST="${RENDER_EXTERNAL_HOSTNAME:-localhost:${PORT}}"
export APP_URL="${APP_URL:-https://${HOST}}"
export SANCTUM_STATEFUL_DOMAINS="${SANCTUM_STATEFUL_DOMAINS:-${HOST}}"
export SESSION_DOMAIN="${SESSION_DOMAIN:-null}"

# A demo with no persistent state: a random key per boot is fine.
if [ -z "${APP_KEY}" ]; then
    export APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
fi

export DB_CONNECTION=sqlite
export DB_DATABASE="${DB_DATABASE:-/tmp/drivedesk.sqlite}"
rm -f "${DB_DATABASE}"
touch "${DB_DATABASE}"

php artisan migrate --force --seed --no-interaction
php artisan config:cache
php artisan route:cache
php artisan view:cache

export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
exec php artisan serve --host=0.0.0.0 --port="${PORT}" --no-reload
