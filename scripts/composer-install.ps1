# Install PHP dependencies using Local WP's bundled PHP (Windows).
# Usage: powershell -ExecutionPolicy Bypass -File scripts/composer-install.ps1

$ErrorActionPreference = 'Stop'
$pluginRoot = Split-Path $PSScriptRoot -Parent
Set-Location $pluginRoot

$phpVersions = @(
	"$env:APPDATA\Local\lightning-services\php-8.2.30+1\bin\win32\php.exe",
	"$env:APPDATA\Local\lightning-services\php-8.2.29+0\bin\win32\php.exe",
	"$env:APPDATA\Local\lightning-services\php-8.2.27+1\bin\win32\php.exe"
)

$php = $phpVersions | Where-Object { Test-Path $_ } | Select-Object -First 1

if (-not $php) {
	Write-Error @"
PHP not found. Either:
  1. Open Local → your site → Open Site Shell, then run: composer install --no-dev
  2. Install Composer for Windows: https://getcomposer.org/download/
"@
}

$phpDir = Split-Path $php -Parent

if (-not (Test-Path 'composer.phar')) {
	Write-Host 'Downloading composer.phar...'
	Invoke-WebRequest -Uri 'https://getcomposer.org/download/latest-stable/composer.phar' -OutFile 'composer.phar' -UseBasicParsing
}

Write-Host "Using PHP: $php"
& $php -d "extension_dir=$phpDir\ext" -d extension=php_openssl.dll -d extension=php_curl.dll -d extension=php_mbstring.dll -d extension=php_zip.dll composer.phar install --no-dev @args

Write-Host 'Done. vendor/autoload.php is ready.'
