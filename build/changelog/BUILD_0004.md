# DataForm 5.0.0-RC.5.build.0004

## Schwerpunkt
Kontobezogene Sicherheitsstufen und zentrale Verwaltung der Zwei-Faktor-Pflicht.

## Änderungen
- Sicherheitsstufen `basic`, `standard`, `enhanced` und `critical` je Benutzerkonto.
- Sicherheitsstufe und 2FA-Pflicht direkt in der Benutzerverwaltung bearbeitbar.
- `enhanced` und `critical` erzwingen automatisch 2FA.
- Administratorkonten können nicht auf `basic` gesetzt werden.
- Benutzerübersicht zeigt Sicherheitsstufe, 2FA-Status und offene Pflicht.
- Die Laufzeitprüfung berücksichtigt Sicherheitsstufen zusätzlich zur globalen Adminrichtlinie.
- Änderungen an Sicherheitsstufe und 2FA-Pflicht werden im Audit-Log protokolliert.
- SQL- und PHP-Migration für bestehende Installationen.
