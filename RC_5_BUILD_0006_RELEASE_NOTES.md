# DataForm 5.0.0-RC.5.build.0006

## Passwortlebenszyklus

- Passwortablauf je Sicherheitsstufe: Basis 365, Standard 180, Erhöht 90, Kritisch 60 Tage.
- Warnfristen: 21, 14, 14 und 10 Tage.
- Passwort-Historie: 3, 5, 8 und 12 frühere Passwörter.
- Administrativ gesetzte Passwörter erzwingen einen Wechsel bei der nächsten Anmeldung.
- Neue persönliche Route `/account/password`.
- Upgrade: `database/releases/rc_5_build_0006_upgrade.sql`.
