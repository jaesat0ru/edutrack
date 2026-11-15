#!/bin/sh
# Runs every time the server starts, once the host's settings are available.
set -e

PORT="${PORT:-10000}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Apache's user may not be able to read the host's secret file, so keep a private copy it can read.
if [ -f /etc/secrets/firebase.json ]; then
    mkdir -p storage/app/firebase
    cp /etc/secrets/firebase.json storage/app/firebase/firebase.json
    chown www-data:www-data storage/app/firebase/firebase.json
    chmod 600 storage/app/firebase/firebase.json
    export FIREBASE_CREDENTIALS=/var/www/html/storage/app/firebase/firebase.json
fi

mkdir -p storage/app/public
php artisan storage:link --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
