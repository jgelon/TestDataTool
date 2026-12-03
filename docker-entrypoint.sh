#!/bin/sh
set -e

php artisan migrate --force --no-interaction

if [ "${RUN_SEEDERS:-false}" = "true" ]; then
    php artisan db:seed --force --no-interaction
fi

exec "$@"
