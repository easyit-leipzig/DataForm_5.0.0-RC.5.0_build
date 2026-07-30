$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
php tools/build_release.php
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
Write-Host 'Release liegt im Ordner dist.'
