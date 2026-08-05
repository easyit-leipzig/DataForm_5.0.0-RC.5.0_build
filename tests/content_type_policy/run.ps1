$php = if (Get-Command php -ErrorAction SilentlyContinue) { 'php' } elseif (Test-Path 'C:\xampp\php\php.exe') { 'C:\xampp\php\php.exe' } else { throw 'PHP wurde nicht gefunden.' }
& $php (Join-Path $PSScriptRoot 'run.php')
exit $LASTEXITCODE
