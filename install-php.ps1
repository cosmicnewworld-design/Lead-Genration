# Manual PHP + Composer Setup for Windows
# This script downloads and installs PHP and Composer manually

$ErrorActionPreference = "Stop"
$ProgressPreference = "SilentlyContinue"

# Use GitHub releases instead - more reliable
Write-Host "Downloading PHP 8.2 from GitHub..." -ForegroundColor Cyan
$phpUrl = "https://github.com/php/php-src/releases/download/php-8.2.0/php-8.2.0-nts-Win32-vs16-x64.zip"

$phpDir = "C:\php82"
New-Item -ItemType Directory -Path $phpDir -Force | Out-Null

try {
    # Try a more complete working URL
    $alternateUrl = "https://windows.php.net/downloads/releases/php-8.2.20-nts-Win32-vs17-x64.zip"
    Invoke-WebRequest -Uri $alternateUrl -OutFile "$phpDir\php.zip" -TimeoutSec 600 -UseBasicParsing
    Write-Host "Download successful!" -ForegroundColor Green
    
    Expand-Archive -Path "$phpDir\php.zip" -DestinationPath $phpDir -Force
    Remove-Item "$phpDir\php.zip"
    
    # Copy php.ini
    if (Test-Path "$phpDir\php.ini-development") {
        Copy-Item "$phpDir\php.ini-development" "$phpDir\php.ini"
    }
    
    # Add to PATH
    $env:PATH += ";$phpDir"
    [Environment]::SetEnvironmentVariable("PATH", $env:PATH + ";$phpDir", "User")
    
    Write-Host "PHP installed successfully!" -ForegroundColor Green
    & "$phpDir\php.exe" -v
} catch {
    Write-Host "Error during PHP installation: $_" -ForegroundColor Red
    exit 1
}
