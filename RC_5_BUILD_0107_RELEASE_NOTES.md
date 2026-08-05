# DataForm 5.0.0-RC.5.build.0107 – WORK-BUILD

## Schwerpunkt

Validierung und kontrollierte Verarbeitung des HTTP-`Via`-Headers in vertrauenswürdigen Proxy-Ketten.

## Änderungen

- neue zentrale `ViaHeaderPolicy`
- nicht vertrauenswürdige `Via`-Header werden entfernt
- Größen- und Hop-Limits
- Protokoll-, Syntax- und Duplikatprüfung
- Ausführung vor `Forwarded`- und `X-Forwarded-*`-Verarbeitung
- automatisierte Tests und Einbindung in das WORK-Abschluss-Gate

## Status

- Status: WORK-BUILD
- Repository-Freigabe: Nein
- Reale Datenbank-Zielabnahme weiterhin erforderlich
