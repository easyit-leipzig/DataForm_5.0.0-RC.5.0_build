$php = if (Test-Path 'C:\xampp\php\php.exe') { 'C:\xampp\php\php.exe' } else { 'php' }
& $php "$PSScriptRoot\run.php"
exit $LASTEXITCODE
