# DataForm 5.0.0-RC.5.0 – Final Master

Konsolidierter RC-Master für die weitere Entwicklung von DataForm.

## Installation

1. Projekt in das XAMPP-Webverzeichnis entpacken.
2. `.env.example` nach `.env` kopieren und Datenbankzugang eintragen.
3. Apache und MariaDB starten.
4. Installer über den vorgesehenen Webpfad öffnen.
5. Nach der Installation das Diagnosecenter unter `/admin/system-check` prüfen.

## Wichtige Verzeichnisse

- `app/` Anwendung und Module
- `database/migrations/` verbindliche Migrationen
- `docs/` Betriebs-, Release- und Tutorialdokumentation
- `tests/` automatisierte Prüfungen
- `tools/` Build- und Releasewerkzeuge

## Sicherheit

Eine reale `.env`, Laufzeitprotokolle und lokale Freigaben gehören nicht in ein Release oder Repository.

Weitere Hinweise: `docs/FINAL_MASTER_KONSOLIDIERUNG.md`.
