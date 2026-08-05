# DataForm 5.0.0-RC.5.build.0100 – WORK-BUILD

## Schwerpunkt

Zentrale, vertrauensbasierte Ermittlung der Client-IP-Adresse hinter Reverse Proxies.

## Änderungen

- neuer `ClientAddressResolver`
- direkte Gegenstelle bleibt Standardquelle
- `X-Forwarded-For` wird nur bei explizit vertrauenswürdigem Proxy ausgewertet
- Auflösung der Clientadresse von rechts nach links durch die Proxy-Kette
- ungültige IP-Adressen, Steuerzeichen und überlange Proxy-Ketten werden verworfen
- Session-Netzwerkbindung verwendet die zentral aufgelöste Clientadresse
- neue automatisierte Resolver-Prüfung

## Status

WORK-BUILD; keine Repository-Freigabe.
