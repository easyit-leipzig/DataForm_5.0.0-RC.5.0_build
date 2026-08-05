@echo off
setlocal
set "ROOT=%~dp0..\.."
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" set "PHP=php"
if not exist "%ROOT%\.env.target" (
  echo FEHLER: .env.target fehlt. Kopieren Sie .env.target.example.
  exit /b 2
)
cd /d "%ROOT%"
"%PHP%" tests\target_environment\run.php
exit /b %ERRORLEVEL%
