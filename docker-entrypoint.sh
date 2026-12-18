#!/usr/bin/env sh
set -eu

# Railway MySQL service variables are commonly exposed under MYSQL* names.
export DB_CONNECTION="${DB_CONNECTION:-mysql}"
export DATABASE_URL="${DATABASE_URL:-${MYSQL_URL:-}}"

if [ -z "${DATABASE_URL:-}" ]; then
    export DB_HOST="${DB_HOST:-${MYSQLHOST:-}}"
    export DB_PORT="${DB_PORT:-${MYSQLPORT:-3306}}"
    export DB_DATABASE="${DB_DATABASE:-${MYSQLDATABASE:-}}"
    export DB_USERNAME="${DB_USERNAME:-${MYSQLUSER:-}}"
    export DB_PASSWORD="${DB_PASSWORD:-${MYSQLPASSWORD:-}}"
fi

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is required. Set it to a Laravel key (php artisan key:generate --show)." >&2
    exit 1
fi

if [ -z "${DATABASE_URL:-}" ] && { [ -z "${DB_HOST:-}" ] || [ -z "${DB_DATABASE:-}" ] || [ -z "${DB_USERNAME:-}" ]; }; then
    echo "Database configuration is required. Link a Railway MySQL service or set DATABASE_URL/DB_* variables." >&2
    exit 1
fi

php artisan config:clear

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
