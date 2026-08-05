@echo off
cd /d %~dp0\..\..
php tests\target_environment\run.php
exit /b %errorlevel%
