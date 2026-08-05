@echo off
setlocal
set PHP_EXE=php
if exist C:\xampp\php\php.exe set PHP_EXE=C:\xampp\php\php.exe
"%PHP_EXE%" "%~dp0full_run.php"
exit /b %ERRORLEVEL%
