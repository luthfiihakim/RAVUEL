#!/usr/bin/env bash
set -euo pipefail

APP_DIR=/var/www/ravuel
export COMPOSER_ALLOW_SUPERUSER=1

cd "${APP_DIR}"

php artisan down --retry=30 || true

git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache

PHPV="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
systemctl reload "php${PHPV}-fpm"

php artisan up
echo "Updated."
