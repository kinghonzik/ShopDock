#!/bin/sh

set -eu

APP_ROOT="/var/www/html/backend"

if [ -d "$APP_ROOT" ]; then
    mkdir -p \
        "$APP_ROOT/storage/framework/cache/data" \
        "$APP_ROOT/storage/framework/sessions" \
        "$APP_ROOT/storage/framework/views" \
        "$APP_ROOT/storage/logs" \
        "$APP_ROOT/bootstrap/cache"

    chmod -R 0777 "$APP_ROOT/storage" "$APP_ROOT/bootstrap/cache" || true

    if [ -f "$APP_ROOT/artisan" ] && [ ! -L "$APP_ROOT/public/storage" ]; then
        (cd "$APP_ROOT" && php artisan storage:link) || true
    fi
fi

exec docker-php-entrypoint "$@"
