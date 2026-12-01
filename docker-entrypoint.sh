#!/bin/sh
set -e

php artisan package:discover --ansi
php artisan filament:upgrade

# Ejecuta la migración de ser necesario 

exec "$@"