# Testprotokoll Phase 19 – Datenbankabnahme

**Stand:** 4.0.0-RC.5.0-pre3  
**Datum:** 29.07.2026

## In dieser Build-Umgebung ausgeführt

- PHP-Syntaxprüfung aller PHP-Dateien: **bestanden**
- Phase-18-Sicherheitsregression: **bestanden**
- Vorhandensein aller fünf SQL-Artefakte: **bestanden**
- SHA-256-Manifest erzeugt: **bestanden**
- `database/schema.sql` entspricht dem konsolidierten Clean-Schema: **bestanden**
- Phase-19-Migration und Versionskennung: **bestanden**

## Noch in XAMPP/MariaDB auszuführen

Der dynamische Test `tests/database_acceptance/run.php` konnte in der Build-Umgebung nicht ausgeführt werden, weil die dortige PHP-CLI kein `pdo_mysql` bereitstellt. Dies ist kein als bestanden gewerteter Datenbanktest.

Unter XAMPP ausführen:

```bat
tests\database_acceptance\run.bat
```

Der Test erzeugt isolierte temporäre Datenbanken und prüft:

1. Clean-Installation,
2. Demo-Installation,
3. Upgrade von RC.4,
4. Erhalt vorhandener Benutzer und Nutzdaten,
5. strukturelle Gleichheit von Clean- und Upgrade-Schema,
6. vollständiges Schema-Rollback auf RC.4,
7. Erhalt der Nutzdaten beim Rollback,
8. erneutes Vorwärtsupgrade nach dem Rollback.

Eine Freigabe von Phase 19 als praktisch abgenommen darf erst erfolgen, wenn `tests/database_acceptance/RESULTS.md` ohne Fehler erzeugt wurde.
