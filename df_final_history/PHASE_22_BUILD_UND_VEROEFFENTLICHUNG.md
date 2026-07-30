# Phase 22 – Build und Veröffentlichung

## Ziel

Phase 22 erzeugt aus dem konsolidierten Phase-21-Stand ein bereinigtes und nachvollziehbares Releaseartefakt. Interne Entwicklungsdaten und Laufzeitinhalte werden ausgeschlossen; jede veröffentlichte Datei wird über ein Manifest erfasst.

## Buildregeln

Vom Veröffentlichungsartefakt ausgeschlossen werden insbesondere:

- `.git` und andere Versionsverwaltungsdaten,
- `.env` und lokale Geheimnisse,
- Logs, Cache, Sitzungen, hochgeladene und gestagte Dateien,
- temporäre Testdatenbanken und vorherige ZIP-Artefakte,
- IDE- und Betriebssystemmetadaten.

Leere, zur Laufzeit benötigte Verzeichnisse erhalten eine `.gitkeep`-Datei und einen Zugriffsschutz, sofern sie im Webroot liegen.

## Freigabestufen

1. Build validieren.
2. SHA-256 des ZIP-Artefakts prüfen.
3. XAMPP-/MariaDB-Abnahme ausführen.
4. `FINAL_RELEASE_APPROVAL.md` vollständig abzeichnen.
5. Erst danach Versionskennung ohne `pre` setzen und erneut bauen.
