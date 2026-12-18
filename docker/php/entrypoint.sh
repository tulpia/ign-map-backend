#!/bin/sh
# Dev bootstrap for the app container. Every step is idempotent, so it is safe
# to run on each start.
set -e

cd /var/www/html

if [ ! -f .env ]; then
    echo "[entrypoint] .env missing, copying .env.example"
    cp .env.example .env
fi

if [ ! -f vendor/autoload.php ]; then
    echo "[entrypoint] Installing Composer dependencies"
    composer install --no-interaction --prefer-dist
fi

if ! grep -qE '^APP_KEY=.+' .env; then
    echo "[entrypoint] Generating APP_KEY"
    php artisan key:generate --no-interaction
fi

if [ ! -L public/storage ]; then
    php artisan storage:link --no-interaction
fi

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --no-interaction
fi

exec "$@"
