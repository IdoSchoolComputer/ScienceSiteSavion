# Local development: starts a private MariaDB and PHP's web server.
#   powershell -ExecutionPolicy Bypass -File tools\dev.ps1          # database + site on http://127.0.0.1:8080
#   powershell -ExecutionPolicy Bypass -File tools\dev.ps1 -Test    # database + automated tests
param([switch]$Test)

$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
$local = Join-Path $root '.local'
$data = Join-Path $local 'db'
$port = 3307

$mariadb = (Get-ChildItem 'C:\Program Files\MariaDB*\bin' -Directory -ErrorAction SilentlyContinue | Select-Object -Last 1).FullName
if (-not $mariadb) { throw 'MariaDB is not installed.' }
$php = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $php) {
    $php = (Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP*\php.exe" | Select-Object -Last 1).FullName
}
if (-not $php) { throw 'PHP is not installed.' }

New-Item -ItemType Directory -Force $local | Out-Null
$ini = Join-Path $local 'php.ini'
@"
extension_dir="$(Join-Path (Split-Path $php) 'ext')"
extension=pdo_mysql
extension=mbstring
extension=openssl
extension=fileinfo
error_log="$(Join-Path $local 'php-errors.log')"
"@ | Set-Content -Encoding ascii $ini

if (-not (Test-Path (Join-Path $data 'mysql'))) {
    # Local-only database: it listens on 127.0.0.1 and holds test data.
    & "$mariadb\mariadb-install-db.exe" "--datadir=$data" | Out-Null
}
function Test-Database { & "$mariadb\mariadb-admin.exe" --protocol=tcp -h 127.0.0.1 -P $port -u root ping 2>$null; return $LASTEXITCODE -eq 0 }
$ErrorActionPreference = 'Continue'
if (-not (Test-Database)) {
    Start-Process -WindowStyle Hidden "$mariadb\mariadbd.exe" -ArgumentList "--datadir=`"$data`"", "--port=$port", '--bind-address=127.0.0.1'
    foreach ($i in 1..30) { Start-Sleep -Milliseconds 500; if (Test-Database) { break } }
}
if (-not (Test-Database)) { throw 'The local database did not start.' }
& "$mariadb\mariadb.exe" --protocol=tcp -h 127.0.0.1 -P $port -u root -e 'CREATE DATABASE IF NOT EXISTS savion CHARACTER SET utf8mb4; CREATE DATABASE IF NOT EXISTS savion_test CHARACTER SET utf8mb4;'

if ($Test) {
    $env:SAVION_TEST_DB_PORT = "$port"
    & $php -c $ini (Join-Path $root 'tests\run.php')
    exit $LASTEXITCODE
}

$config = Join-Path $root 'public\config\config.php'
if (-not (Test-Path $config)) {
    New-Item -ItemType Directory -Force (Split-Path $config) | Out-Null
    $bytes = New-Object byte[] 24
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    $key = -join ($bytes | ForEach-Object { $_.ToString('x2') })
    @"
<?php
return [
    'db' => ['host' => '127.0.0.1', 'port' => $port, 'name' => 'savion', 'user' => 'root', 'password' => ''],
    'setup_key' => '$key',
    'require_https' => false,
];
"@ | Set-Content -Encoding ascii $config
}
Write-Output "Site: http://127.0.0.1:8080   Setup key: see public\config\config.php"
& $php -c $ini -S 127.0.0.1:8080 -t (Join-Path $root 'public') (Join-Path $root 'tools\router.php')
