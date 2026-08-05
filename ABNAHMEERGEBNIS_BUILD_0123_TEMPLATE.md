# Abnahmeergebnis – DataForm RC.5.build.0123

## Identifikation

- Prüfer: `[Name]`
- Datum: `[JJJJ-MM-TT]`
- Uhrzeit: `[HH:MM]`
- Rechner/Betriebssystem: `[Angabe]`
- XAMPP-Version: `[Angabe]`
- PHP-Version: `[Angabe]`
- MariaDB-Version: `[Angabe]`
- Apache-Version: `[Angabe]`
- ZIP-SHA-256: `[Prüfsumme]`

## Automatisierter Lauf

- Startdatei: `XAMPP_FULL_ACCEPTANCE_BUILD_0123.bat`
- Exitcode: `[0/1/3]`
- PASS: `[Anzahl]`
- FAIL: `[Anzahl]`
- BLOCKED: `[Anzahl]`
- Ergebnisdateien: `[Pfade]`

## Manuelle Browserabnahme

| Nr. | Prüfung | Soll | Ist | Status |
|---:|---|---|---|---|
| 1 | Installer öffnet | Installationsseite ohne PHP-Fehler |  | ☐ PASS ☐ FAIL |
| 2 | Neuinstallation | Tabellen und Admin werden angelegt |  | ☐ PASS ☐ FAIL |
| 3 | Admin-Login | Anmeldung erfolgreich |  | ☐ PASS ☐ FAIL |
| 4 | Editor-Rolle | Nur erlaubte Funktionen sichtbar |  | ☐ PASS ☐ FAIL |
| 5 | Viewer-Rolle | Schreibzugriffe verweigert |  | ☐ PASS ☐ FAIL |
| 6 | Tabellen-CRUD | Anlegen, Ändern, Löschen erfolgreich |  | ☐ PASS ☐ FAIL |
| 7 | Feldverwaltung | Feld anlegen und ändern |  | ☐ PASS ☐ FAIL |
| 8 | Datensatz-CRUD | Datensatz vollständig bearbeiten |  | ☐ PASS ☐ FAIL |
| 9 | Paketexport | Gültiges Paket erzeugt |  | ☐ PASS ☐ FAIL |
| 10 | Paketimport | Paket geprüft und installiert |  | ☐ PASS ☐ FAIL |
| 11 | Rollback | Ausgangszustand wiederhergestellt |  | ☐ PASS ☐ FAIL |
| 12 | Upgrade RC.4 → RC.5 | Schema und Daten bleiben korrekt |  | ☐ PASS ☐ FAIL |
| 13 | Audit-Log | Kritische Aktionen protokolliert |  | ☐ PASS ☐ FAIL |
| 14 | Logout/Sitzung | Sitzung zuverlässig beendet |  | ☐ PASS ☐ FAIL |

## Abweichungen

`[Keine / genaue Beschreibung mit Reproduktionsschritten]`

## Entscheidung

- ☐ BESTANDEN – Build 0123 ist real auf XAMPP/MariaDB abgenommen.
- ☐ NICHT BESTANDEN – Korrekturen erforderlich.
- ☐ BLOCKIERT – Umgebung oder Voraussetzungen unvollständig.

Unterschrift/Bestätigung: `[Name, Datum]`
