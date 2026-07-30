# Phase 19 – Datenbankabnahme

## Ziel

Phase 19 stellt drei reproduzierbare Datenbankwege bereit und prüft deren strukturelle Gleichheit:

1. Clean-Installation aus `database/releases/phase19/clean_schema.sql`
2. Demo-Installation aus Clean-Schema plus `demo_data.sql`
3. Upgrade vom RC.4-Vergleichsschema über `upgrade_rc4_to_rc5.sql`

Zusätzlich wird das Upgrade vollständig auf das RC.4-Kernschema zurückgesetzt und erneut vorwärts ausgeführt.

## Dateien

- `clean_schema.sql`: konsolidierter Zielschema-Dump ohne historische ALTER-Kette
- `demo_data.sql`: drei Benutzerrollen und ein reproduzierbares Relations-/CRUD-Beispiel
- `rc4_baseline.sql`: technische Vergleichsbasis des unterstützten Ausgangsstands
- `upgrade_rc4_to_rc5.sql`: idempotenter Upgradepfad
- `rollback_rc5_to_rc4.sql`: kontrollierter Rücksetzpfad
- `manifest.json`: SHA-256-Prüfsummen aller Datenbankartefakte
- `tests/database_acceptance/run.php`: automatisierte Abnahme

## Demo-Anmeldungen

Alle drei Demo-Benutzer verwenden ausschließlich in der lokalen Demo-Datenbank das Passwort `Test1234!`:

- `admin.demo`
- `editor.demo`
- `viewer.demo`

Diese Konten dürfen nicht in eine reale Installation übernommen werden.

## Test unter XAMPP

```bat
tests\database_acceptance\run.bat
```

Standardmäßig werden temporäre Datenbanken mit dem Präfix `easy_didak_p19` verwendet. Abweichende Zugangsdaten können über `EASYDIDAK_TEST_HOST`, `EASYDIDAK_TEST_PORT`, `EASYDIDAK_TEST_USER`, `EASYDIDAK_TEST_PASSWORD` und `EASYDIDAK_TEST_PREFIX` gesetzt werden.

## Abnahmekriterien

- Clean-Schema ist ausführbar.
- Demo-Schema enthält drei Datensätze und alle drei Rollen.
- Upgrade erhält vorhandene Benutzer und Nutzdaten.
- Clean- und Upgrade-Kernschema sind identisch.
- Rollback stellt das RC.4-Kernschema wieder her.
- Nutzdaten bleiben auch beim Rollback erhalten.
- Ein erneutes Upgrade nach dem Rollback ist möglich.
