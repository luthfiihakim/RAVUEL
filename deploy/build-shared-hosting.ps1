param(
    [string]$EnvFile = ".env.production",
    [string]$Out = "deploy-package"
)

$ErrorActionPreference = "Stop"

function Assert-Ok([string]$what) {
    if ($LASTEXITCODE -ne 0) { throw "$what failed (exit code $LASTEXITCODE)." }
}

$root = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
Set-Location $root

if (-not (Test-Path $EnvFile)) {
    throw "Create $EnvFile first: copy .env.production.example, fill in APP_KEY, APP_URL and the database values from your host."
}

$envText = Get-Content $EnvFile -Raw
if ($envText -notmatch "(?m)^APP_KEY=base64:.+") { throw "APP_KEY in $EnvFile is empty. Run: php artisan key:generate --show" }
if ($envText -match "(?m)^APP_DEBUG=true") { throw "APP_DEBUG must be false in $EnvFile." }

$work = Join-Path (Split-Path $root -Parent) "ravuel-build"
if (Test-Path $work) { Remove-Item $work -Recurse -Force }
New-Item -ItemType Directory -Path $work | Out-Null

Write-Host "1/6 Copying the project to a temporary folder"
robocopy $root $work /E /XD node_modules vendor .git tests $Out /XF ".env" ".env.*" "*.log" "hot" /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { throw "robocopy failed (exit code $LASTEXITCODE)." }

Push-Location $work
try {
    Write-Host "2/6 composer install --no-dev"
    composer install --no-dev --optimize-autoloader --no-interaction
    Assert-Ok "composer install"

    Write-Host "3/6 npm ci and npm run build"
    npm ci
    Assert-Ok "npm ci"
    npm run build
    Assert-Ok "npm run build"
}
finally {
    Pop-Location
}

Write-Host "4/6 Assembling the package"
$pkg = Join-Path $root $Out
if (Test-Path $pkg) { Remove-Item $pkg -Recurse -Force }
$htdocs = Join-Path $pkg "htdocs"
$app = Join-Path $htdocs "ravuel"
New-Item -ItemType Directory -Path $app -Force | Out-Null

robocopy $work $app /E /XD node_modules public .git /XF ".env" "*.log" /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { throw "robocopy failed (exit code $LASTEXITCODE)." }

robocopy (Join-Path $work "public") $htdocs /E /XF index.php /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { throw "robocopy failed (exit code $LASTEXITCODE)." }

foreach ($dir in @("storage\app\public", "storage\framework\cache\data", "storage\framework\sessions", "storage\framework\views", "storage\logs", "bootstrap\cache")) {
    New-Item -ItemType Directory -Path (Join-Path $app $dir) -Force | Out-Null
}

Copy-Item $EnvFile (Join-Path $app ".env")

$index = @'
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__.'/ravuel/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/ravuel/vendor/autoload.php';

$app = require_once __DIR__.'/ravuel/bootstrap/app.php';

$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
'@
Set-Content -Path (Join-Path $htdocs "index.php") -Value $index -Encoding UTF8

$deny = @'
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order deny,allow
    Deny from all
</IfModule>
'@
Set-Content -Path (Join-Path $app ".htaccess") -Value $deny -Encoding ASCII

Write-Host "5/6 Creating zip files"
$appZip = Join-Path $pkg "ravuel-app.zip"
$vendorZip = Join-Path $pkg "ravuel-vendor.zip"
tar -a -c -f $vendorZip -C $htdocs "ravuel/vendor"
Assert-Ok "creating ravuel-vendor.zip"

$vendorDir = Join-Path $app "vendor"
$vendorTmp = Join-Path $pkg "vendor-tmp"
Move-Item $vendorDir $vendorTmp
try {
    tar -a -c -f $appZip -C $htdocs .
    Assert-Ok "creating ravuel-app.zip"
}
finally {
    Move-Item $vendorTmp $vendorDir
}

Write-Host "6/6 Cleaning up"
Remove-Item $work -Recurse -Force

$appSize = [math]::Round((Get-Item $appZip).Length / 1MB, 1)
$vendorSize = [math]::Round((Get-Item $vendorZip).Length / 1MB, 1)

Write-Host ""
Write-Host "Done. Package folder: $pkg"
Write-Host "  ravuel-app.zip    $appSize MB   extract into htdocs/"
Write-Host "  ravuel-vendor.zip $vendorSize MB   extract into htdocs/ as well (it creates htdocs/ravuel/vendor)"
Write-Host "  htdocs/           the same files unzipped, for FTP upload"
Write-Host "Next: see docs/DEPLOY_INFINITYFREE.md"
