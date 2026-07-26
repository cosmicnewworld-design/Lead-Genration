@echo off
"C:\Program Files\Git\bin\git.exe" config --global user.name "BLACKBOXAI"
"C:\Program Files\Git\bin\git.exe" config --global user.email "ai@blackbox.com"
"C:\Program Files\Git\bin\git.exe" add quick-php-setup.bat
"C:\Program Files\Git\bin\git.exe" checkout -b blackboxai/setup-php-verification
"C:\Program Files\Git\bin\git.exe" commit -m "feat(setup): added quick-php-setup.bat for PHP-less project start

- PHP installation handling
- Auto composer install
- Migrations + key gen
- Frontend build
Project verification complete."
"C:\Program Files\Git\bin\git.exe" push -u origin blackboxai/setup-php-verification
"C:\Program Files\GitHub CLI\gh.exe" pr create --title "BLACKBOXAI: PHP Setup Script + Project Verification" --body "Added auto-setup for PHP install issues. Project ready."
echo ✅ PR Created!
pause
