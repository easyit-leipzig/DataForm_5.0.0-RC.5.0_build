$ErrorActionPreference = 'Stop'
php (Join-Path $PSScriptRoot 'run.php')
exit $LASTEXITCODE
