@echo off
setlocal
cd /d %~dp0
php toolsuild_release.php
if errorlevel 1 exit /b %errorlevel%
echo.
echo Release liegt im Ordner dist.
