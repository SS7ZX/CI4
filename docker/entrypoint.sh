#!/bin/sh
set -eu

if ! printf '%s' "$PORT" | grep -Eq '^[0-9]{1,5}$' || [ "$PORT" -lt 1 ] || [ "$PORT" -gt 65535 ]; then
    printf '%s\n' 'PORT must be an integer between 1 and 65535.' >&2
    exit 1
fi

sed -i "s/^Listen [0-9][0-9]*$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \\*:[0-9][0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p \
    /var/www/html/writable/cache \
    /var/www/html/writable/logs \
    /var/www/html/writable/session \
    /var/www/html/writable/uploads/cv-payments \
    /var/www/html/writable/uploads/cv-photos
chown -R www-data:www-data /var/www/html/writable
chmod -R u+rwX,g+rwX /var/www/html/writable

exec apache2-foreground
