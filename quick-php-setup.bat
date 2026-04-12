@echo off
php -v >nul 2>&1 || (echo PHP PATH missing. Install failed? Add PHP to PATH or restart. pause & exit /b 1)
set PHP_EXE=php
echo Installing PHP dependencies...
%PHP_EXE% composer.phar install
echo Generating app key...
%PHP_EXE% artisan key:generate --no-interaction --force
echo Creating SQLite DB...
md database 2>nul
type nul > database\database.sqlite
echo Running migrations...
%PHP_EXE% artisan migrate --force
echo Building frontend...
npm run build
echo.
echo ✅ Setup complete!
echo Run: php artisan serve
pause
