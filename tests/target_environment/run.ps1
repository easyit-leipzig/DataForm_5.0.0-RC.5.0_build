$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..\..')
php tests/target_environment/run.php
exit $LASTEXITCODE
