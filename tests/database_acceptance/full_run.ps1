$ErrorActionPreference = 'Stop'
$php = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $php -and (Test-Path 'C:\xampp\php\php.exe')) { $php='C:\xampp\php\php.exe' }
if (-not $php) { Write-Error 'PHP wurde nicht gefunden.'; exit 2 }
& $php (Join-Path $PSScriptRoot 'full_run.php')
exit $LASTEXITCODE
