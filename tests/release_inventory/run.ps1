$php = Get-Command php -ErrorAction SilentlyContinue
if (-not $php) { $phpPath = 'C:\xampp\php\php.exe' } else { $phpPath = $php.Source }
& $phpPath (Join-Path $PSScriptRoot 'run.php')
exit $LASTEXITCODE
