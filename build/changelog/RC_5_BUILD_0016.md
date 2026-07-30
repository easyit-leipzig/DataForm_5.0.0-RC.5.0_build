# DataForm 5.0.0-RC.5.build.0016

## Zentrale Synchronisation abgelaufener Passwortmaßnahmen

- Automatische Wiedereröffnung abgelaufener Passwortmaßnahmen ohne vorherige Benutzeranmeldung.
- Manuell auslösbar im Adminbereich unter „Passwortmaßnahmen“.
- Für geplante Wartung ausführbar mit `php tools/password_action_sync.php`.
- Transaktionale Verarbeitung und Historieneintrag `system_password_expiry_sync`.
- Bereits offene oder erzwungene Maßnahmen werden nicht dupliziert.
- Keine neue Datenbankmigration erforderlich; Migrationen bis Build 0012 müssen vorhanden sein.
