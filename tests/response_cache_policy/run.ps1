$php = if (Get-Command php -ErrorAction SilentlyContinue) { 'php' } elseif (Test-Path 'C:\xampp\php\php.exe') { 'C:\xampp\php\php.exe' } else { throw 'PHP nicht gefunden.' }
& $php "$PSScriptRoot\run.php"
exit $LASTEXITCODE
