$ErrorActionPreference = "Stop"
$Root = (Resolve-Path (Join-Path $PSScriptRoot "..\..")).Path
$Php = "C:\xampp\php\php.exe"
if (-not (Test-Path $Php)) {
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($null -eq $cmd) { throw "PHP wurde weder unter C:\xampp\php\php.exe noch im PATH gefunden." }
    $Php = $cmd.Source
}
if (-not (Test-Path (Join-Path $Root ".env.target"))) {
    throw "Es fehlt .env.target. Kopieren Sie .env.target.example und tragen Sie die Testdaten ein."
}
$ResultDir = Join-Path $PSScriptRoot "results"
New-Item -ItemType Directory -Force -Path $ResultDir | Out-Null
$Stamp = Get-Date -Format "yyyyMMdd-HHmmss"
$Log = Join-Path $ResultDir "xampp-acceptance-$Stamp.log"
Push-Location $Root
try {
    & $Php "tests\target_environment\run.php" 2>&1 | Tee-Object -FilePath $Log
    $Code = $LASTEXITCODE
} finally { Pop-Location }
Write-Host "Protokoll: $Log"
exit $Code
