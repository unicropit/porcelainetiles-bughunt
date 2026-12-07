# Runs the backend test suite on Windows and saves the results.
# Usage (from the project folder):
#   powershell -ExecutionPolicy Bypass -File .\run-backend-tests.ps1
#   powershell -ExecutionPolicy Bypass -File .\run-backend-tests.ps1 -Filter BackendAdminModulesTest
param([string]$Filter = '')

$ErrorActionPreference = 'Continue'
Set-Location -Path $PSScriptRoot

$out = Join-Path $PSScriptRoot 'storage\test-results'
New-Item -ItemType Directory -Force -Path $out | Out-Null

Write-Host '== PHP' -ForegroundColor Cyan
php -v | Select-Object -First 1
$mods = php -m
foreach ($m in 'pdo_sqlite', 'sqlite3', 'mbstring', 'fileinfo') {
    if (-not ($mods -contains $m)) {
        Write-Host "Missing PHP extension: $m. Enable 'extension=$m' in php.ini (find it with: php --ini) and try again." -ForegroundColor Red
        exit 2
    }
}

if (-not (Test-Path (Join-Path $PSScriptRoot 'vendor\autoload.php'))) {
    Write-Host 'vendor\ is missing: running composer install' -ForegroundColor Yellow
    composer install --no-interaction
}

# Cached config would point the tests at the real local database; clear it so they always use in-memory SQLite.
php artisan config:clear | Out-Null

Write-Host '== Running tests' -ForegroundColor Cyan
$phpArgs = @('artisan', 'test', '--log-junit', (Join-Path $out 'junit.xml'))
if ($Filter -ne '') { $phpArgs += @('--filter', $Filter) }

$start = Get-Date
& php @phpArgs 2>&1 | Tee-Object -FilePath (Join-Path $out 'output.txt')
$code = $LASTEXITCODE
$secs = [math]::Round(((Get-Date) - $start).TotalSeconds)

Write-Host ''
Write-Host "== Finished in $secs s (exit code $code)" -ForegroundColor Cyan
Write-Host "Full output: storage\test-results\output.txt"
Write-Host "JUnit XML:   storage\test-results\junit.xml"
exit $code
