#!/bin/sh
# Runs on every start: migrations, the demo data on a brand-new database, then Laravel's caches (built here, not in
# the image, because they capture the environment the container runs with).
set -e

# No migrations table yet means a brand-new database
fresh=0
php artisan migrate:status > /dev/null 2>&1 || fresh=1

php artisan migrate --force --no-interaction
if [ "$fresh" = "1" ] && [ "${SEED_ON_FIRST_RUN:-true}" = "true" ]; then
  php artisan db:seed --force --no-interaction
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
