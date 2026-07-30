# DataForm 5.0.0-RC.5.build.0015

## Automatische Wiedereröffnung von Passwortmaßnahmen

- Ein erneut abgelaufenes Passwort öffnet eine zuvor erledigte Maßnahme beim nächsten erfolgreichen Login automatisch wieder.
- Die Wiedereröffnung wird als `system_password_expired` in `password_action_history` protokolliert.
- Eine administrative Erzwingung des Passwortwechsels setzt die Maßnahme sofort auf `forced`.
- Die administrative Wiedereröffnung wird als `admin_password_change_forced` historisiert.
- Erinnerungs- und Bearbeitungszeitpunkte werden bei der Wiedereröffnung zurückgesetzt.
- Unveränderte offene oder erzwungene Zustände erzeugen keine doppelten Historieneinträge.
- Keine zusätzliche Datenbankmigration erforderlich; Migrationen bis einschließlich Build 0012 müssen vorhanden sein.
