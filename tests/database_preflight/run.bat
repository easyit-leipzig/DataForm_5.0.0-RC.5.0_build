@echo off
setlocal
cd /d "%~dp0\..\.."
where php >nul 2>nul
if errorlevel 1 (
  echo PHP wurde nicht im PATH gefunden.
  echo XAMPP-Beispiel: C:\xampp\php\php.exe tests\database_preflight\run.php
  exit /b 2
)
php tests\database_preflight\run.php
exit /b %errorlevel%
