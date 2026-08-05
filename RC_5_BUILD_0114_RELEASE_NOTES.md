# DataForm 5.0.0-RC.5.build.0114 – WORK

## Schwerpunkt

Härtung der PDO-/MariaDB-Verbindungsparameter durch eine zentrale Datenbankverbindungsrichtlinie.

## Änderungen

- freigegebener Zeichensatz ausschließlich `utf8mb4`
- validierte Host-, Port- und Datenbanknamen
- native Prepared Statements
- PDO-Ausnahmemodus und nicht-stringifizierte Fetches
- begrenzter Verbindungs-Timeout
- standardmäßig keine persistenten Verbindungen
- kontrollierte gepufferte Abfragen
- strenger SQL-Modus
- definierte Datenbankzeitzone
- automatisierte Policy-Prüfung

## Status

WORK-BUILD; reale MariaDB-/MySQL-Zielumgebungstests bleiben erforderlich.
