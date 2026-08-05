@echo off
set PHP_EXE=php
where php >nul 2>nul
if errorlevel 1 set PHP_EXE=C:\xampp\php\php.exe
"%PHP_EXE%" "%~dp0run.php"
exit /b %errorlevel%
