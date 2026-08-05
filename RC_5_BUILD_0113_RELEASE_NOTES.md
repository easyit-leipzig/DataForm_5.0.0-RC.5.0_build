# RC.5.build.0113-WORK – Release Notes

Version: `5.0.0-RC.5.build.0113`

## Schwerpunkt
Zentrale Datenbank-Transaktionssicherheit.

## Neu
- `TransactionManager` für einheitliches BEGIN/COMMIT/ROLLBACK.
- verschachtelte Transaktionen über SAVEPOINTS.
- Deadlock-/Lock-Timeout-Retry für bekannte SQLSTATE- und MySQL-Fehlercodes.
- konfigurierbare Wiederholungen, Zeitgrenze und SAVEPOINT-Nutzung.
- automatisierter Test mit PDO-Testdouble ohne externen Datenbankserver.

## Status
WORK-BUILD. Reale MariaDB-/MySQL-Zielabnahmen bleiben gesondert erforderlich.
