# DataForm 5.0.0-RC.5.build.0018

## Änderungen

- Datenbankgestützter Sperrschutz über `GET_LOCK()` verhindert parallele Passwortmaßnahmen-Synchronisationen.
- Übersprungene Läufe werden mit Status `skipped` protokolliert.
- Fehlgeschlagene Läufe werden mit gekürzter Fehlermeldung dauerhaft gespeichert.
- Laufzeit jedes Laufs wird in Millisekunden erfasst.
- Adminübersicht zeigt Laufzeit und letzte Fehlermeldung.
- CLI-, manuelle und automatische Läufe verwenden dieselbe Sperr- und Protokollierungslogik.

## Upgrade

`database/releases/rc_5_build_0018_upgrade.sql` einmal auf einer bestehenden Datenbank ausführen.
