# easyDidak – Migrationstest Phase 10 bis Phase 12.3

## Zweck

Der Test prüft einen repräsentativen Phase-10-Datenbestand gegen den kumulativen aktuellen Schema-Updater bis Phase 12.3.

## Achtung

Die angegebene Testdatenbank wird zu Beginn vollständig gelöscht und neu erstellt. Niemals eine produktive Datenbank angeben.

## Voraussetzungen

- PHP 8.2 oder neuer
- PDO MySQL
- MariaDB/MySQL
- Recht zum Erstellen und Löschen der Testdatenbank

## Windows/XAMPP

```bat
tests\migration\run_migration_test.bat
```

Mit abweichenden Zugangsdaten:

```powershell
powershell -ExecutionPolicy Bypass -File tests\migration\run_migration_test.ps1 `
  -HostName 127.0.0.1 -Port 3306 -User root -Password "" `
  -Database easy_didak_migration_test
```

## Geprüft wird

- Import eines Phase-10-Ausgangsbestands
- Ergänzung aller Phase-12-Spalten
- Erhalt von Nutzdaten, DataForm-Feldern und Relationen
- Erhalt der n:m-Konfiguration und n:m-Zuordnungen
- Speicherung abhängiger Auswahlfelder
- Speicherung der DataForm-Eigenschaften
- Erzeugung einer `[dataformname].php`
- Tabellenumbenennung mit Nachführung der DataForm und Relationen
- Erhalt der Datensätze nach Umbenennung
- mehrfach ausführbare, idempotente Migration

## Ergebnisdateien

```text
tests/migration/results.json
tests/migration/RESULTS.md
```

Exitcode `0` bedeutet: alle Prüfungen bestanden.  
Exitcode `1` bedeutet: mindestens eine Prüfung fehlgeschlagen.

## Abgrenzung

Die historischen ZIP-Dateien werden nicht im selben PHP-Prozess geladen, da sie identische Namespaces und Klassennamen enthalten. Geprüft wird der fachlich entscheidende Upgradeweg:

```text
Phase-10-Schema und Phase-10-Daten
→ aktueller kumulativer Schema-Updater
→ Phase-12.3-Funktionen und Bestandsschutz
```
