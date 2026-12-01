#!/bin/sh
set -e

# A Render informa a porta pela variável PORT.
PORT="${PORT:-8080}"
sed -i "s/Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Certificado do MySQL gerenciado (Aiven), colado na variável MYSQL_CA_CERT.
if [ -n "$MYSQL_CA_CERT" ]; then
  printf '%s\n' "$MYSQL_CA_CERT" > /var/www/html/storage/mysql-ca.pem
  export MYSQL_ATTR_SSL_CA=/var/www/html/storage/mysql-ca.pem
fi

php artisan config:cache
php artisan route:cache
php artisan migrate --force
php artisan db:seed --force

exec apache2-foreground
