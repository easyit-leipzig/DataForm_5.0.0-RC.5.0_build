@echo off
setlocal EnableExtensions EnableDelayedExpansion
cd /d "%~dp0"
echo ============================================================
echo DataForm RC.5.build.0124 - GESAMTABNAHME XAMPP/MariaDB
echo ============================================================
set "PHP_EXE="
if defined XAMPP_ROOT if exist "%XAMPP_ROOT%\php\php.exe" set "PHP_EXE=%XAMPP_ROOT%\php\php.exe"
if not defined PHP_EXE if exist "D:\xampp\php\php.exe" (set "XAMPP_ROOT=D:\xampp"&set "PHP_EXE=D:\xampp\php\php.exe")
if not defined PHP_EXE if exist "C:\xampp\php\php.exe" (set "XAMPP_ROOT=C:\xampp"&set "PHP_EXE=C:\xampp\php\php.exe")
if not defined PHP_EXE for /f "delims=" %%P in ('where php.exe 2^>nul') do if not defined PHP_EXE set "PHP_EXE=%%P"
if not defined PHP_EXE goto ASK
 goto FOUND
:ASK
set /p "XAMPP_ROOT=XAMPP-Verzeichnis eingeben (z. B. D:\xampp): "
if exist "%XAMPP_ROOT%\php\php.exe" (set "PHP_EXE=%XAMPP_ROOT%\php\php.exe"&goto FOUND)
echo [FEHLER] php.exe nicht gefunden.&goto ASK
:FOUND
echo [OK] PHP: "%PHP_EXE%"
"%PHP_EXE%" -r "exit(extension_loaded('pdo_mysql')&&extension_loaded('mbstring')&&extension_loaded('zip')?0:1);" || goto FAIL
if not exist ".env.target" (copy /Y ".env.target.example" ".env.target" >nul&echo [HINWEIS] .env.target erzeugt. Destruktive Freigabe pruefen und BAT erneut starten.&exit /b 3)
call :RUN "1/8 Datenbank Clean-Upgrade-Rollback" tests\database_acceptance\full_run.php || goto FAIL
call :RUN "2/8 Datenbank-Abnahmestatus" tests\database_acceptance_status\run.php || goto FAIL
call :RUN "3/8 Installationsvergleich" tests\installation_compare\run.php || goto FAIL
if exist ".env" del /Q ".env" >nul 2>nul
call :RUN "4/8 Laufzeitartefakte bereinigen" tools\cleanup_acceptance_runtime.php || goto FAIL
call :RUN "5/8 Paketintegritaet" tests\package_integrity\run.php || goto FAIL
call :RUN "6/8 Browser-Konfiguration" tools\configure_acceptance_web.php || goto FAIL
call :RUN "7/8 Code-/Schema-Validator" tests\code_schema_validator\run.php || goto FAIL
call :RUN "8/8 Acceptance-Gate" tests\acceptance_build_gate\run.php || goto FAIL
echo.&echo [PASS] GESAMTABNAHME AUTOMATISCH BESTANDEN.&echo Browser: admin.demo / admin&exit /b 0
:RUN
echo [%~1]
"%PHP_EXE%" "%~2"
exit /b %errorlevel%
:FAIL
echo.&echo [FAIL] Gesamtabnahme abgebrochen. Letzte Detaildateien unter tests\...\RESULTS.* pruefen.&exit /b 1
