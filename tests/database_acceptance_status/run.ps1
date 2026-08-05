$ErrorActionPreference = 'Stop'
$php = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $php) { $php = 'C:\xampp\php\php.exe' }
& $php (Join-Path $PSScriptRoot 'run.php')
exit $LASTEXITCODE
