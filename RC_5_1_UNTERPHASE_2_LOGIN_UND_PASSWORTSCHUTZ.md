# DataForm 5.0.0-RC.5.1.2

## Umgesetzt

- Datenbankgestützter Fehlversuchszähler
- Automatische Kontosperre nach konfigurierbarer Anzahl fehlerhafter Anmeldungen
- Standard: fünf Fehlversuche und 15 Minuten Sperrzeit
- Automatische Rücksetzung nach erfolgreicher Anmeldung
- Manuelle Entsperrung in der Benutzerverwaltung
- Passwort-Mindestlänge standardmäßig zwölf Zeichen
- Pflicht für Großbuchstaben, Kleinbuchstaben, Ziffern und Sonderzeichen
- Anmeldename darf nicht Bestandteil des Passworts sein
- Passwortänderungszeitpunkt wird gespeichert

## Datenbankaktualisierung

Bei bestehenden Installationen die Migration über den Migrationsmanager ausführen. Alternativ kann `database/releases/rc_5_1_2_upgrade.sql` einmalig importiert werden.

## Konfiguration

```env
MAX_LOGIN_ATTEMPTS=5
LOGIN_LOCKOUT_SECONDS=900
PASSWORD_MIN_LENGTH=12
```
