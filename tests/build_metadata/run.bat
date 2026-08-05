@echo off
setlocal
set PHP_BIN=php
if exist C:\xampp\php\php.exe set PHP_BIN=C:\xampp\php\php.exe
"%PHP_BIN%" "%~dp0run.php"
exit /b %ERRORLEVEL%
