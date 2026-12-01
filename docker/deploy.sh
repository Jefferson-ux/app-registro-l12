#!/bin/sh
# chmod +x docker/deploy.sh
set -e
cd "$(dirname "$0")"

git pull
docker compose up -d --build
docker compose exec -T app composer install --no-dev --optimize-autoloader
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan optimize:clear
docker compose exec -T app php artisan optimize
docker compose exec -T app php artisan queue:restart

echo "Despliegue terminado"