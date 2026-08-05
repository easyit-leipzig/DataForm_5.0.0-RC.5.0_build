@echo off
set PHP=php
if exist C:\xampp\php\php.exe set PHP=C:\xampp\php\php.exe
"%PHP%" "%~dp0run.php"
exit /b %ERRORLEVEL%
