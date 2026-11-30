#!/usr/bin/env bash
# Instalación inicial. Ejecutar desde la raíz del proyecto en el host:
#   bash docker/setup.sh
# Requiere Docker y Docker Compose. Idempotente.
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
    cp .env.example .env
    echo "Creado .env a partir de .env.example"
fi

docker compose up -d --build

docker compose exec -T app composer install --no-interaction
docker compose exec -T app npm ci
docker compose exec -T app npm run build

if ! grep -qE '^APP_KEY=.+' .env; then
    docker compose exec -T app php artisan key:generate
fi

if ! grep -qE '^APP_HASH_KEY=.+' .env; then
    docker compose exec -T app php artisan cpp:generar-hash-key
fi

docker compose exec -T app php artisan migrate --seed --force
docker compose exec -T app php artisan storage:link || true

# El worker y el scheduler toman el código y la configuración nuevos.
docker compose restart worker scheduler

echo
echo "Listo. Abre ${APP_URL:-http://localhost:8080}"
echo "Primer administrador: docker compose exec app php artisan cpp:crear-admin"
