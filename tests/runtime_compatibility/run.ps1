Set-Location (Join-Path $PSScriptRoot "..\..")
php tests/runtime_compatibility/run.php
exit $LASTEXITCODE
