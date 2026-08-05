# DataForm 5.0.0-RC.5.build.0023 – WORK-BUILD

## Änderungen

- JSON-Export der Synchronisationsdiagnose mit Diagnosewerten, Filtern und bis zu 500 Läufen.
- Sitzungsbezogen speicherbare Synchronisationsfilter für Administratoren.
- Löschfunktion für gespeicherte Filtervorgaben.
- Wiederöffnung quittierter Fehlerfälle mit dokumentierbarer Begründung im Audit-Log.
- Verbindliche Verzeichniskennzeichnung WORK, DEV und RELEASE.

## Neue Routen

- `GET /admin/security/password-actions/diagnostics.json`
- `POST /admin/security/password-actions/sync-filter-save`
- `POST /admin/security/password-actions/sync-filter-clear`

## Datenbank

Keine zusätzliche Migration erforderlich.
