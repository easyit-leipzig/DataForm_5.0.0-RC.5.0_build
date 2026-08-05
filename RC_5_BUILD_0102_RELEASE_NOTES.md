# DataForm 5.0.0-RC.5.build.0102 – WORK-BUILD

## Schwerpunkt

Validierung des HTTP-`Expect`-Headers vor Methodenüberschreibung, Content-Type-, CORS- und Sessionverarbeitung.

## Änderungen

- neue zentrale `ExpectHeaderPolicy`
- ausschließlich explizit zugelassene Erwartungen
- standardmäßig nur `100-continue`
- Content-Length- und Bodygrößenprüfung
- HTTP 417 bei ungültigen oder nicht unterstützten Erwartungen
- neue automatisierte Testgruppe `tests/expect_header_policy`
- Einbindung in das WORK-Abschluss-Gate

## Status

WORK-BUILD; Repository-Freigabe: Nein.
