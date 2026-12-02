#!/bin/sh
set -e
cd /var/www/html
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs database
[ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && touch "${DB_DATABASE:-database/database.sqlite}"
chown -R www-data:www-data storage bootstrap/cache database 2>/dev/null || true

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
# Isi data awal (akun demo, ruangan, sesi, jadwal) hanya sekali: set RUN_SEED=true pada deploy pertama.
[ "${RUN_SEED:-false}" = "true" ] && php artisan db:seed --force
exec "$@"
