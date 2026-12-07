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

# Short summary for pasting into a chat model (Open WebUI, etc.): totals plus only the failed tests.
$junit = Join-Path $out 'junit.xml'
$summary = Join-Path $out 'summary.txt'
if (Test-Path $junit) {
    [xml]$xml = Get-Content $junit -Raw
    $cases = $xml.SelectNodes('//testcase')
    $failed = @($cases | Where-Object { $_.SelectSingleNode('failure|error') })
    $lines = @(
        "Backend test summary - $(Get-Date -Format 'yyyy-MM-dd HH:mm')",
        (php -v | Select-Object -First 1),
        "Total: $($cases.Count)  Passed: $($cases.Count - $failed.Count)  Failed: $($failed.Count)  Time: $secs s",
        ''
    )
    foreach ($c in $failed) {
        $f = $c.SelectSingleNode('failure|error')
        $msg = ($f.InnerText -split "`n" | Where-Object { $_.Trim() -ne '' } | Select-Object -First 12) -join "`n"
        $lines += "FAILED: $($c.class) > $($c.name)"
        $lines += "File: $($c.file):$($c.line)"
        $lines += $msg
        $lines += ''
    }
    if ($failed.Count -eq 0) { $lines += 'All tests passed.' }
    [IO.File]::WriteAllLines($summary, $lines, (New-Object Text.UTF8Encoding $false))
}

Write-Host ''
Write-Host "== Finished in $secs s (exit code $code)" -ForegroundColor Cyan
Write-Host "Summary:     storage\test-results\summary.txt   <- give this file to Qwen" -ForegroundColor Green
Write-Host "Full output: storage\test-results\output.txt"
Write-Host "JUnit XML:   storage\test-results\junit.xml"
exit $code
