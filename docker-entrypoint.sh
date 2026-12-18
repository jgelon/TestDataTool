#!/bin/sh
set -e

# A separate worker container uses the same image with RUN_MIGRATIONS=false, so only one container migrates.
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

if [ "${RUN_SEEDERS:-false}" = "true" ]; then
    php artisan db:seed --force --no-interaction
fi

# RUN_QUEUE_WORKER=true runs a queue worker next to the web server in this container (it handles the
# imports when IMPORT_QUEUE=true). The loop starts it again when it stops, which it does by design
# every hour so that it picks up a new version. The worker runs as the web server's user, so the files
# it writes can be used by the web server.
if [ "${RUN_QUEUE_WORKER:-false}" = "true" ]; then
    if [ "$(id -u)" = "0" ]; then
        run_as="runuser -u www-data --"
    else
        run_as=""
    fi

    (
        while true; do
            $run_as php artisan queue:work --sleep=3 --tries=1 --max-time=3600 --no-interaction || true
            sleep 2
        done
    ) &
fi

exec "$@"
