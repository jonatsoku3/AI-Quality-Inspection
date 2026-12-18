$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$php = 'C:\xampp\php\php.exe'

if (-not (Test-Path $php)) {
    throw "PHP was not found at $php"
}

Set-Location $root

python -m pip install -r ai-service\requirements.txt
python ai-service\tools\make_bootstrap_samples.py --output-dir public\samples
& $php artisan config:clear

$logs = Join-Path $root 'storage\logs'
New-Item -ItemType Directory -Force -Path $logs | Out-Null

$aiPort = Get-NetTCPConnection -LocalPort 8081 -ErrorAction SilentlyContinue
if (-not $aiPort) {
    $env:AI_BOOTSTRAP_MODE = 'auto'
    Start-Process -FilePath 'python' `
        -ArgumentList @('-m', 'uvicorn', 'app.main:app', '--host', '127.0.0.1', '--port', '8081') `
        -WorkingDirectory (Join-Path $root 'ai-service') `
        -WindowStyle Hidden `
        -RedirectStandardOutput (Join-Path $logs 'ai-service.out.log') `
        -RedirectStandardError (Join-Path $logs 'ai-service.err.log') | Out-Null
}

$laravelPort = Get-NetTCPConnection -LocalPort 8000 -ErrorAction SilentlyContinue
if (-not $laravelPort) {
    Start-Process -FilePath $php `
        -ArgumentList @('artisan', 'serve', '--host=127.0.0.1', '--port=8000') `
        -WorkingDirectory $root `
        -WindowStyle Hidden `
        -RedirectStandardOutput (Join-Path $logs 'artisan-serve.out.log') `
        -RedirectStandardError (Join-Path $logs 'artisan-serve.err.log') | Out-Null
}

Start-Sleep -Seconds 3

$aiHealth = Invoke-WebRequest -Uri 'http://127.0.0.1:8081/health' -UseBasicParsing -TimeoutSec 15
$webHealth = Invoke-WebRequest -Uri 'http://127.0.0.1:8000/' -UseBasicParsing -TimeoutSec 15

Write-Output "AI service: $($aiHealth.StatusCode) http://127.0.0.1:8081/health"
Write-Output "Laravel UI: $($webHealth.StatusCode) http://127.0.0.1:8000"
Write-Output "Open http://127.0.0.1:8000 and click Load OK sample or Load NG sample."
