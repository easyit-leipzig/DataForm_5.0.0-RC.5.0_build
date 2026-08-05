# XAMPP-Zielumgebungstest – RC.5.build.0048

## 1. Voraussetzungen

- Apache und MariaDB im XAMPP Control Panel starten.
- In `C:\xampp\php\php.ini` müssen `extension=pdo_mysql` und `extension=mysqli` aktiviert sein.
- Danach Apache neu starten.

## 2. Testdatenbank anlegen

```sql
CREATE DATABASE dataform5_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'dataform_test'@'localhost' IDENTIFIED BY 'dataform_test';
GRANT ALL PRIVILEGES ON dataform5_test.* TO 'dataform_test'@'localhost';
FLUSH PRIVILEGES;
```

## 3. Umgebungsvariablen setzen

PowerShell:

```powershell
$env:DB_HOST='127.0.0.1'
$env:DB_PORT='3306'
$env:DB_DATABASE='dataform5_test'
$env:DB_USERNAME='dataform_test'
$env:DB_PASSWORD='dataform_test'
```

## 4. Vorprüfung

```powershell
.\tests\database_preflight\run.ps1
```

Erwartet wird `PASS` für `PDO MySQL` und `Datenbankverbindung`.

## 5. Vollständige Abnahme

```powershell
.\tests\target_environment\run.ps1
```

Der Schritt `Neuinstallation, Upgrade und Rollback` darf erst dann als bestanden gelten, wenn der Datenbank-Abnahmelauf ohne Fehler beendet wurde.
