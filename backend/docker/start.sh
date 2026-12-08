#!/bin/sh
set -e

# No sessions or encrypted cookies are used, so a key generated per boot is enough.
if [ -z "$APP_KEY" ]; then
    export APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
fi

# Managed MySQL hosts require TLS. The image trusts the system CA bundle (enough for TiDB Cloud);
# a host with its own CA (e.g. Aiven) passes the PEM text in DB_CA_CERT.
if [ -n "$DB_CA_CERT" ]; then
    printf '%s\n' "$DB_CA_CERT" > /tmp/db-ca.pem
    export MYSQL_ATTR_SSL_CA=/tmp/db-ca.pem
fi

php artisan config:cache
php artisan route:cache

# Demo deployment: every boot (deploy or wake-up after idle) restores the seed data.
php artisan migrate:fresh --seed --force

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}" --no-reload
