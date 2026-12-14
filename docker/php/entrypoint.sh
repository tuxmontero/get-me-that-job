#!/bin/sh
set -eu

cd /var/www/html

mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

if [ ! -f .env ]; then
    cp .env.example .env
fi

# Keep the generated application key across container recreations.
KEY_FILE="storage/app/.app-key"
if [ -z "${APP_KEY:-}" ]; then
    if [ ! -s "$KEY_FILE" ]; then
        php artisan key:generate --show --no-ansi > "$KEY_FILE"
        chmod 600 "$KEY_FILE"
    fi
    APP_KEY="$(cat "$KEY_FILE")"
    export APP_KEY

    if ! grep -q '^APP_KEY=base64:' .env; then
        printf "\nAPP_KEY=%s\n" "$APP_KEY" >> .env
    fi
fi

php artisan package:discover --quiet

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force --no-interaction

    if [ ! -L public/storage ]; then
        php artisan storage:link --no-interaction || true
    fi

    if [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
        php artisan app:create-admin \
            --name="${ADMIN_NAME:-Get Me That Job Admin}" \
            --email="${ADMIN_EMAIL}" \
            --password="${ADMIN_PASSWORD}"
    fi
fi

if [ "${APP_ENV:-production}" = "production" ] && [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    php artisan filament:optimize
fi

exec "$@"
