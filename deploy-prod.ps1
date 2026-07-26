param(
    [string]$EnvFile = ".env.production"
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path $EnvFile)) {
    Write-Host "Missing $EnvFile file. Copy .env.production.example first." -ForegroundColor Red
    exit 1
}

Copy-Item $EnvFile ".env" -Force

docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml exec -T app php artisan migrate --force
try {
    docker compose -f docker-compose.prod.yml exec -T app php artisan tenants:migrate --force
} catch {
    Write-Host "tenants:migrate failed or no tenants yet. Continuing..." -ForegroundColor Yellow
}

try {
    docker compose -f docker-compose.prod.yml exec -T app php artisan storage:link
} catch {
    Write-Host "storage:link failed (this can be harmless if the link already exists)." -ForegroundColor Yellow
}
docker compose -f docker-compose.prod.yml exec -T app php artisan config:cache
docker compose -f docker-compose.prod.yml exec -T app php artisan route:cache
docker compose -f docker-compose.prod.yml exec -T app php artisan view:cache

Write-Host "Post-deploy verification..." -ForegroundColor Cyan
docker compose -f docker-compose.prod.yml exec -T app php artisan app:preflight
if ($LASTEXITCODE -ne 0) {
    Write-Host "Preflight failed — fix .env / secrets before going live." -ForegroundColor Red
    exit 1
}
try {
    docker compose -f docker-compose.prod.yml exec -T app php artisan ops:scorecard
} catch {
    Write-Host "ops:scorecard warning (non-fatal)." -ForegroundColor Yellow
}

Write-Host "Deployment complete. App should be available on port 8080." -ForegroundColor Green
