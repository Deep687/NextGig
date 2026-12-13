#!/bin/sh
# Container entrypoint for Render: one container runs Apache, the queue worker and the scheduler.
set -e

cd /var/www/html

# Render sets PORT (default 10000); Apache must listen on it.
PORT="${PORT:-10000}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Laravel needs these writable at runtime.
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage bootstrap/cache

php artisan migrate --force -vvv
SEED_DEMO="${SEED_DEMO:-true}" php artisan db:seed --class=RenderSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Background worker + scheduler (the nightly demo:reset runs from the scheduler).
(while true; do php artisan queue:work --tries=3 --max-time=3600 || true; sleep 2; done) &
(while true; do php artisan schedule:run >/dev/null 2>&1 || true; sleep 60; done) &

exec apache2-foreground
