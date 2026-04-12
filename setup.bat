@echo off
REM Automated Setup Script for Lead Generation SaaS (Windows PowerShell)
REM Run this after PHP is installed

setlocal enabledelayedexpansion

echo.
echo 🚀 Lead Generation SaaS - Automated Setup
echo ==========================================
echo.

REM Check PHP
echo Checking PHP installation...
php -v >nul 2>&1
if errorlevel 1 (
    echo ❌ PHP not found. Please install PHP first.
    exit /b 1
)
echo ✅ PHP found
php -v | findstr /R "PHP [0-9]" 

REM Check composer.phar
if not exist "composer.phar" (
    echo.
    echo Creating composer.phar...
    powershell -Command "Invoke-WebRequest https://getcomposer.org/composer.phar -OutFile composer.phar"
)

echo.
echo Installing PHP dependencies...
php composer.phar install --no-dev
echo ✅ Dependencies installed

echo.
echo Generating APP_KEY...
php artisan key:generate
echo ✅ APP_KEY generated

echo.
echo Running database migrations...
php artisan migrate --force
echo ✅ Migrations completed

echo.
echo Seeding database with sample data...
php artisan db:seed --class=LeadSeeder
php artisan db:seed --class=PipelineStageSeeder
php artisan db:seed --class=PlanSeeder
echo ✅ Database seeded

echo.
echo Building frontend assets...
npm run build
echo ✅ Frontend built

echo.
echo Caching configuration...
php artisan config:cache
php artisan route:cache
php artisan view:cache
echo ✅ Configuration cached

echo.
echo Creating storage symlink...
php artisan storage:link
if errorlevel 1 (
    echo Storage link already exists
)

echo.
echo ==========================================
echo ✅ Setup Complete!
echo ==========================================
echo.
echo 🚀 To start the application:
echo.
echo   Terminal 1 (Laravel):
echo   php artisan serve
echo.
echo   Terminal 2 (Frontend):
echo   npm run dev
echo.
echo 📱 Open: http://localhost:8000
echo.

pause
