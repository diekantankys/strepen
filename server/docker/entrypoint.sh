#!/bin/sh
set -e

# Prepare the app before php-fpm starts, as www-data so php-fpm can write all storage files
if [ "$1" = php-fpm ]; then
    chown -R www-data:www-data storage bootstrap/cache
    su-exec www-data php artisan migrate --force
    su-exec www-data php artisan optimize
fi

exec "$@"
