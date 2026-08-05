$ErrorActionPreference = 'Stop'
$root = Resolve-Path (Join-Path $PSScriptRoot '..\..')
Set-Location $root
$php = Get-Command php -ErrorAction SilentlyContinue
if (-not $php) {
    $xampp = 'C:\xampp\php\php.exe'
    if (Test-Path $xampp) { $php = $xampp } else { Write-Error 'PHP nicht gefunden. PHP in PATH aufnehmen oder C:\xampp\php\php.exe verwenden.'; exit 2 }
}
& $php 'tests\database_preflight\run.php'
exit $LASTEXITCODE
