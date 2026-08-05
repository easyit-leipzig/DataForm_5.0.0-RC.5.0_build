# RC.5.build.0112-WORK – Release Notes

Version: `5.0.0-RC.5.build.0112`
Status: `WORK-BUILD`

## Neu

- Zentrale `Accept-Charset`-Richtlinie.
- Begrenzung von Headergröße und Zeichensatzbereichen.
- Validierung von Zeichensatznamen, `q`-Werten, Wildcards und Duplikaten.
- Ablehnung nicht unterstützter Zeichensätze mit HTTP `406`.
- Einbindung vor `Accept-Language` und der allgemeinen `Accept`-Header-Prüfung.
- Neue Konfiguration: `ACCEPT_CHARSET_MAX_BYTES`, `ACCEPT_CHARSET_MAX_RANGES`, `ACCEPT_CHARSET_SUPPORTED`.
