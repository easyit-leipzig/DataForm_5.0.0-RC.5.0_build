@echo off
cd /d %~dp0\..\..
php tests\runtime_compatibility\run.php
pause
