@echo off
cd /d "%~dp0\..\.."
php tests\migration\run.php
exit /b %ERRORLEVEL%
