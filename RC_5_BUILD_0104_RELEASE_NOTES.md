# DataForm 5.0.0-RC.5.build.0104 – WORK-BUILD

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

## Range-Header-Härtung

Build 0104 ergänzt eine zentrale Prüfung des HTTP-`Range`-Headers. Standardmäßig ist nur ein einzelner Bytebereich zulässig. Ungültige Einheiten, Mehrfachbereiche, umgekehrte Grenzen, Steuerzeichen und Range-Anfragen mit schreibenden Methoden werden vor Sessionstart und Routing mit HTTP 416 abgewiesen.
