# DataForm 5.0.0-RC.5.0 – Final Master

Stand: 30.07.2026

## Zweck

Dieser Stand ist der konsolidierte Ausgangspunkt für die weitere Core-Entwicklung. Er enthält den produktiven Anwendungscode, Migrationen, Tests, Betriebswerkzeuge und die erforderliche Dokumentation. Historische Phasenprotokolle, alte Build-Ausgaben, erzeugte Testergebnisse, lokale Laufzeitdaten und doppelte Dateien wurden aus dem Master entfernt.

## Verbindliche Struktur

- `app/` – Anwendungscode
- `config/` – Konfiguration und Version
- `database/` – Schema, Releases und Migrationen
- `docs/` – aktive Dokumentation und Tutorials
- `public/` – öffentlicher Einstiegspunkt
- `storage/` – nur Laufzeitvorlagen; produktive Daten werden lokal erzeugt
- `tests/` – ausführbare Testquellen und Fixtures
- `tools/` – Build-, Diagnose- und Release-Werkzeuge

## Entfernt oder ausgelagert

- `dist/` und frühere Release-Stagings
- lokale `.env`
- doppelte Root-Kopien von Controllern, Services und Migrationen
- Phase- und Testprotokolle 1–26
- erzeugte Testergebnisdateien
- lokale Logs, Caches, Freigaben und Diagnoseausgaben

## Versionsbasis

`5.0.0-RC.5.0 – Final Master`
