#!/usr/bin/env bash
set -euo pipefail

if [[ ! -f ".env.production" ]]; then
  echo "Missing .env.production file. Copy .env.production.example first."
  exit 1
fi

cp .env.production .env

docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml exec -T app php artisan migrate --force
docker compose -f docker-compose.prod.yml exec -T app php artisan tenants:migrate --force || true
docker compose -f docker-compose.prod.yml exec -T app php artisan storage:link || true
docker compose -f docker-compose.prod.yml exec -T app php artisan config:cache
docker compose -f docker-compose.prod.yml exec -T app php artisan route:cache
docker compose -f docker-compose.prod.yml exec -T app php artisan view:cache

echo "Post-deploy verification..."
docker compose -f docker-compose.prod.yml exec -T app php artisan app:preflight || {
  echo "Preflight failed — fix .env / secrets before going live."
  exit 1
}
docker compose -f docker-compose.prod.yml exec -T app php artisan ops:scorecard || true

echo "Deployment complete. App should be available on port 8080."
