# DataForm 5.0.0-RC.5.build.0108 – WORK-BUILD

## Schwerpunkt

Validierung bedingter HTTP-Anfragen (`If-Match`, `If-None-Match`, `If-Modified-Since`, `If-Unmodified-Since`, `If-Range`).

## Änderungen

- neue zentrale `ConditionalRequestPolicy`
- strikte ETag- und Datumsvalidierung
- Konfliktprüfung kombinierter Bedingungen
- `If-Range` nur gemeinsam mit `Range`
- Einbindung vor Methodenüberschreibung und Sessionstart
