# Rollback – RC.5.build.0044 WORK

Ein Rollback darf nur auf Basis eines vor dem Upgrade erzeugten vollständigen Backups erfolgen.

1. Anwendung in Wartungsmodus versetzen.
2. Datenbankverbindungen mit Schreibzugriff beenden.
3. Datenbankbackup des vorherigen Stands wiederherstellen.
4. vorheriges Anwendungspaket vollständig wiederherstellen.
5. vorherige Konfiguration und nutzergenerierte Dateien zurückspielen.
6. Version, Login, Rollen und zentrale CRUD-Routen prüfen.
7. Wartungsmodus erst nach erfolgreicher Prüfung beenden.

Für die neuen Freigabetabellen wird kein destruktives automatisches Down-Skript ausgeführt, weil dadurch Audit- und Abnahmenachweise verloren gehen könnten.
