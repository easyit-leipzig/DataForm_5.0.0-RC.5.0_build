$php = 'php'
if (Test-Path 'C:\xampp\php\php.exe') { $php = 'C:\xampp\php\php.exe' }
& $php "$PSScriptRoot\run.php"
exit $LASTEXITCODE
