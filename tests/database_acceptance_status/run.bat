@echo off
setlocal
set "PHP_BIN=php"
where php >nul 2>&1 || set "PHP_BIN=C:\xampp\php\php.exe"
"%PHP_BIN%" "%~dp0run.php"
exit /b %ERRORLEVEL%
