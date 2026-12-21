#!/bin/sh
set -eu

cd /var/www/html

PORT="${PORT:-10000}"
sed -i "s/listen 10000;/listen ${PORT};/" /etc/nginx/nginx.conf

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is missing. Set it in the Render environment." >&2
    exit 1
fi

php artisan storage:link --force >/dev/null 2>&1 || true

php artisan config:cache
php artisan route:cache
php artisan view:cache

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

if [ "${RUN_SEEDERS:-false}" = "true" ]; then
    php artisan db:seed --force --no-interaction
fi

php-fpm -D
exec nginx -g "daemon off;"
