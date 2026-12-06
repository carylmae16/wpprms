#!/usr/bin/env bash
set -euo pipefail

# Render injects $PORT (default 10000); configure Apache to listen on it dynamically
APP_PORT="${PORT:-10000}"
sed -ri "s/Listen [0-9]+/Listen ${APP_PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${APP_PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure runtime directories exist and are writable by Apache
mkdir -p \
    /var/www/html/storage/app/private \
    /var/www/html/storage/app/public \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

cd /var/www/html

# Clear any stale cached files before reading Render environment variables
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Run forward migrations safely (never destructive)
php artisan migrate --force

# Always ensure required roles, permissions, and system settings exist (idempotent)
php artisan db:seed --class=RoleAndPermissionSeeder --force
php artisan db:seed --class=SystemSettingSeeder --force

# Optional academic POC demo seeders — enabled only when SEED_DEMO_DATA=true in Render env vars
if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
    php artisan db:seed --class=SampleDataSeeder --force
    php artisan db:seed --class=V1ReferenceSeeder --force
    php artisan db:seed --class=WorkflowSampleSeeder --force
fi

# Cache configuration, routes, and views for fast production responses
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
