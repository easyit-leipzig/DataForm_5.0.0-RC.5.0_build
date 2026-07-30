# Phase 21 – RC-Gesamtabnahme

Phase 21 konsolidiert die Sicherheits-, Datenbank- und Paketmanagerprüfungen der Phasen 18 bis 20.

## Neu integriert

- zentrale Ausnahmebehandlung mit produktionsgerechter 500-Seite,
- protokollierte unbehandelte Fehler ohne Detailausgabe im Produktionsmodus,
- zentrale Sicherheitsheader,
- statische Inventarisierung aller 65 Routen und aller POST-Aktionen,
- Prüfung von CRUD-, Relations-, Hilfe- und Paket-Rundlaufpfaden,
- vollständige Datei `KNOWN_ISSUES.md`,
- ausführbarer RC-Abnahmetest unter `tests/rc_acceptance/`,
- Versionsstand `4.0.0-RC.5.0-pre5`, Phase 21.

## Ausführung unter XAMPP

```bat
tests\rc_acceptance\run.bat
```

Zusätzlich sind auszuführen:

```bat
tests\database_acceptance\run.bat
tests\package_security\run.bat
php tests\security\phase18_static_test.php
php tools\route_audit.php
```

Browser- und Datenbanktests gelten erst nach einem realen Lauf in der Zielumgebung als bestanden.
