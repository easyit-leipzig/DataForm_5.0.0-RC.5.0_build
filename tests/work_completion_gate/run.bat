@echo off
set PHP_EXE=C:\xampp\php\php.exe
if not exist "%PHP_EXE%" set PHP_EXE=php
"%PHP_EXE%" "%~dp0run.php"
exit /b %ERRORLEVEL%
