$ErrorActionPreference = "Stop"
$Php = "C:\xampp\php\php.exe"
if (-not (Test-Path $Php)) {
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($null -eq $cmd) { throw "PHP wurde nicht gefunden." }
    $Php = $cmd.Source
}
& $Php (Join-Path $PSScriptRoot "run.php")
exit $LASTEXITCODE
