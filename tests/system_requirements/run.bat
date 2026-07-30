@echo off
cd /d "%~dp0\..\.."
php tests\system_requirements\run.php
exit /b %errorlevel%
