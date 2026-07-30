# Upgrade auf RC.5.0-pre6

## Sicherung

Vor jedem Upgrade müssen Projektordner und Datenbank vollständig gesichert werden. Die lokale `.env` wird nicht durch das Releasepaket ersetzt.

## Upgrade von RC.4

1. Bestehende Anwendung außer Betrieb nehmen.
2. Datenbank und Projektordner sichern.
3. Neue Dateien einspielen; vorhandene `.env` und benötigte Laufzeitdaten beibehalten.
4. `database/releases/phase19/upgrade_rc4_to_rc5.sql` oder die vorgesehenen Migrationen ausführen.
5. Mindestens einen aktiven Benutzer mit Rolle `admin` sicherstellen.
6. Schreibrechte für `storage/logs`, `storage/cache` und `storage/package-imports` prüfen.
7. Anmeldung, Rollen und Audit-Log testen.
8. `tests/database_acceptance/run.php`, `tests/package_security/run.php` und `tests/rc_acceptance/run.php` ausführen.

## Neuinstallation

Für Neuinstallationen ist `database/schema.sql` maßgeblich. Demo-Daten liegen getrennt unter `database/releases/phase19/demo_data.sql` und dürfen nur in lokalen Testsystemen importiert werden.

## Rücksetzung

Der technische Rücksetzpfad auf die RC.4-Vergleichsbasis liegt unter `database/releases/phase19/rollback_rc5_to_rc4.sql`. Vor seiner Verwendung ist zwingend eine aktuelle Datenbanksicherung anzulegen.
