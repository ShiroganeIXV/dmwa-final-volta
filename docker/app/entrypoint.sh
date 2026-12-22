#!/bin/sh
set -e
mkdir -p /var/www/storage/uploads /var/www/storage/sessions /var/www/storage/logs /var/www/storage/cache
chown www-data:www-data /var/www/storage /var/www/storage/uploads /var/www/storage/sessions /var/www/storage/logs /var/www/storage/cache
exec "$@"
