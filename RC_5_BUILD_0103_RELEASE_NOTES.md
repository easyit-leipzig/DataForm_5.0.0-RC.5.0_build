# DataForm 5.0.0-RC.5.build.0103 – WORK-BUILD

## Schwerpunkt

Absicherung von HTTP-Trailer- und TE-Headern.

## Änderungen

- zentrale `TrailerHeaderPolicy`
- Trailer standardmäßig deaktiviert
- Begrenzung und Syntaxprüfung der Trailer-Deklaration
- Blockierung sicherheitskritischer Trailer-Feldnamen
- Einbindung vor Expect-, Cookie-, Host- und Sessionverarbeitung
- automatisierte Prüfung unter `tests/trailer_header_policy/`

## Status

WORK-BUILD; reale Datenbank-Zielabnahme weiterhin ausstehend.
