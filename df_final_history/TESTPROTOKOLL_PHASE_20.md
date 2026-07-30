# Testprotokoll Phase 20 – Paketmanager-Härtung

**Stand:** 4.0.0-RC.5.0-pre4  
**Datum:** 29.07.2026

## Automatisierte Prüfungen

- gültiges Manifest akzeptiert
- gültige CREATE-TABLE-Anweisung akzeptiert
- manipulierter SHA-256-Hash blockiert
- Mehrfachanweisung blockiert
- falsches CREATE-TABLE-Ziel blockiert
- Standalone-Paket im zentralen Import blockiert
- unbekannter Umschlagschlüssel blockiert
- mehr als 5000 Seed-Zeilen blockiert
- falsche Dateiendung blockiert
- übergroßer Upload blockiert
- falscher Dateikopf blockiert

Die erzeugten Ergebnisse liegen unter `tests/package_security/RESULTS.md` und `RESULTS.json`.

## Noch praktisch unter XAMPP zu prüfen

1. echtes gültiges Exportpaket hochladen und installieren,
2. jede manipulierte Datei aus `tests/package_security/fixtures` hochladen,
3. Abbruch prüfen und kontrollieren, dass die Staging-Datei gelöscht wurde,
4. Ablaufzeit verkürzen und automatische Bereinigung prüfen,
5. Export–Import–Rollback-Rundlauf gegen MariaDB durchführen.
