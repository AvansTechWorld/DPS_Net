#!/bin/bash
set -e
: "${PORT:=80}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/\*:80/*:${PORT}/" /etc/apache2/sites-enabled/000-default.conf
mkdir -p /srv/dpsnet/storage/logs
chown -R www-data:www-data /srv/dpsnet/storage
exec apache2-foreground
