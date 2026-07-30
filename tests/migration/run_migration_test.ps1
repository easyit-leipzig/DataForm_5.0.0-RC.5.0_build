param([string]$HostName="127.0.0.1",[int]$Port=3306,[string]$User="root",[string]$Password="",[string]$Database="easy_didak_migration_test")
$env:EASYDIDAK_TEST_HOST=$HostName
$env:EASYDIDAK_TEST_PORT="$Port"
$env:EASYDIDAK_TEST_USER=$User
$env:EASYDIDAK_TEST_PASSWORD=$Password
$env:EASYDIDAK_TEST_DATABASE=$Database
Set-Location (Resolve-Path "$PSScriptRoot\..\..")
php tests/migration/run.php
exit $LASTEXITCODE
