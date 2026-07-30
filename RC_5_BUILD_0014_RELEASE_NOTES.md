# DataForm 5.0.0-RC.5.build.0014

## Automatische Erledigung von Passwortmaßnahmen

- Ein erfolgreicher persönlicher Passwortwechsel setzt die zugehörige Passwortmaßnahme automatisch auf `processed`.
- Der Abschluss wird mit `action_type=system_password_changed` in `password_action_history` protokolliert.
- Systemseitige Abschlüsse sind in Einzelansicht und Gesamthistorie eindeutig als „System“ gekennzeichnet.
- Die Aktualisierung erfolgt in derselben Datenbanktransaktion wie der Passwortwechsel.
- Keine neue Datenbankmigration erforderlich; Build 0012 muss zuvor migriert worden sein.
