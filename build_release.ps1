$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

php -r "exit(class_exists('ZipArchive') ? 0 : 1);"
$hasZipArchive = ($LASTEXITCODE -eq 0)

if ($hasZipArchive) {
    php tools/build_release.php
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
} else {
    Write-Host 'ext-zip ist nicht aktiv. PowerShell Compress-Archive wird als sicherer Windows-Fallback verwendet.' -ForegroundColor Yellow
    php tools/build_release.php --stage-only
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

    $version = php -r "$v=require 'config/version.php'; echo $v['version'];"
    if ($LASTEXITCODE -ne 0 -or [string]::IsNullOrWhiteSpace($version)) { throw 'Versionsnummer konnte nicht gelesen werden.' }
    $releaseName = "DataForm_$version"
    $stage = Join-Path $PSScriptRoot "dist\$releaseName"
    $zip = Join-Path $PSScriptRoot "dist\$releaseName.zip"
    if (Test-Path $zip) { Remove-Item $zip -Force }
    Compress-Archive -Path $stage -DestinationPath $zip -CompressionLevel Optimal -Force
    $sha = (Get-FileHash -Path $zip -Algorithm SHA256).Hash.ToLowerInvariant()
    "$sha  $releaseName.zip" | Set-Content -Path (Join-Path $PSScriptRoot 'dist\SHA256SUMS.txt') -Encoding ascii
    Write-Host "Build: $zip"
    Write-Host "SHA-256: $sha"
}
Write-Host 'Release liegt im Ordner dist.'
