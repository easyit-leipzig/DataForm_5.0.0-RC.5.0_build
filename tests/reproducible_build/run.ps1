$ErrorActionPreference = 'Stop'
$php = 'php'
if (Test-Path 'C:\xampp\php\php.exe') { $php = 'C:\xampp\php\php.exe' }
& $php (Join-Path $PSScriptRoot 'run.php')
exit $LASTEXITCODE
