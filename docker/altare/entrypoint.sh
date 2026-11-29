#!/bin/sh
set -eu

cd /var/www/html

: "${APP_KEY:?Set APP_KEY in the Altare app environment}"

if [ -z "${MYSQL_HOST:-}" ] && [ -z "${DB_HOST:-}" ] && [ -z "${MYSQL_URL:-}" ] && [ -z "${DB_URL:-}" ]; then
    echo "Altare MySQL is not connected yet; migrations and admin setup are skipped." >&2
    exec "$@"
fi

: "${MYSQL_CA_CERT:?Set MYSQL_CA_CERT to the Altare MySQL CA certificate}"

mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

if [ ! -f storage/app/private/.permissions-ready ]; then
    chown -R www-data:www-data storage bootstrap/cache
    touch storage/app/private/.permissions-ready
    chown www-data:www-data storage/app/private/.permissions-ready
else
    chown www-data:www-data \
        storage \
        storage/app \
        storage/app/private \
        storage/app/public \
        storage/framework \
        storage/framework/cache \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache
fi

printf '%s\n' "$MYSQL_CA_CERT" > /tmp/altare-mysql-ca.pem
chmod 0644 /tmp/altare-mysql-ca.pem
export MYSQL_ATTR_SSL_CA=/tmp/altare-mysql-ca.pem
unset MYSQL_CA_CERT

php artisan migrate --force

if [ "${BOOTSTRAP_ADMIN:-false}" = "true" ]; then
    : "${BOOTSTRAP_ADMIN_USERNAME:?Set BOOTSTRAP_ADMIN_USERNAME}"
    : "${BOOTSTRAP_ADMIN_EMAIL:?Set BOOTSTRAP_ADMIN_EMAIL}"
    : "${BOOTSTRAP_ADMIN_PASSWORD:?Set BOOTSTRAP_ADMIN_PASSWORD}"
    php artisan db:seed --class='Database\Seeders\ProductionAdminSeeder' --force
    unset BOOTSTRAP_ADMIN BOOTSTRAP_ADMIN_USERNAME BOOTSTRAP_ADMIN_EMAIL BOOTSTRAP_ADMIN_PASSWORD
fi

exec "$@"
