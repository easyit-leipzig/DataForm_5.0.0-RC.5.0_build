# DataForm RC.5.build

Dieser Ordner kennzeichnet den laufenden Entwicklungszweig nach dem eingefrorenen Referenzstand.

## Aktueller Build

- Version: `5.0.0-RC.5.build.0001`
- Ausgangsstand: `5.0.0-RC.5.1.7`
- Status: Entwicklung
- Datenbankmigration: nicht erforderlich

## Build-Regeln

1. Jeder weitere Arbeitsschritt erhöht die vierstellige Buildnummer.
2. Jede Änderung wird in `build/changelog/` dokumentiert.
3. SQL-Änderungen werden ausschließlich in `build/migrations/` ergänzt.
4. Tests und Abnahmeprotokolle werden in `build/tests/` abgelegt.
5. Ein offizieller RC wird erst nach vollständiger Abnahme aus diesem Zweig erzeugt.
6. Alte freigegebene ZIP-Stände bleiben unverändert erhalten.

## Installation zum Test

Den Ordner beispielsweise nach

`C:\xampp\htdocs\DataForm_5.0.0-RC.5.build`

entpacken. Bestehende Produktivordner zunächst nicht löschen.
