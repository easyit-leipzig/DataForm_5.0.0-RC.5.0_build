# Phase 43 – Echte Paketprüfung

Der WORK-Build 0043 ergänzt eine reproduzierbare Prüfung des vollständigen Projektpakets.

## Prüfumfang

- vollständiges Dateiinventar mit relativen Pfaden
- Dateigröße und SHA-256 für jede inventarisierte Datei
- Versionsabgleich zwischen `config/version.php` und `BUILD_STATUS.md`
- Kontrolle des WORK-Status und der fehlenden Repository-Freigabe
- Prüfung unverzichtbarer Projektbestandteile
- Erkennung typischer Geheimnis-, Sicherungs- und temporärer Dateien
- kanonischer SHA-256-Nachweis des Paketmanifests

## Ausführung

```bash
php tests/package_integrity/run.php
```

## Ergebnisse

- `tests/package_integrity/PACKAGE_MANIFEST.json`
- `tests/package_integrity/PACKAGE_REPORT.json`
- `tests/package_integrity/PACKAGE_REPORT.md`

Der Vergleich zum Vorgänger ist als Buildzuordnung dokumentiert. Ein vollständiger Binär- oder Dateidiff setzt das separat bereitgestellte Vorgängerpaket voraus.
