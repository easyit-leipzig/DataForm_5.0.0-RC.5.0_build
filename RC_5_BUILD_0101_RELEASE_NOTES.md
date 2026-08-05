# RC.5.build.0101 – Release Notes

**Status:** WORK-BUILD  
**Version:** 5.0.0-RC.5.build.0101

## Schwerpunkt

Validierung des standardisierten HTTP-`Forwarded`-Headers nach RFC-7239-Grundsätzen.

## Änderungen

- neue zentrale `ForwardedHeaderPolicy`
- Header von nicht vertrauenswürdigen Gegenstellen werden entfernt
- Syntax-, Parameter-, Host-, Proto- und Hop-Prüfung für vertrauenswürdige Proxies
- Begrenzung der Headergröße und Elementanzahl
- Einbindung vor der bisherigen X-Forwarded-Proxyprüfung
- automatisierter Test und Einbindung in das WORK-Abschluss-Gate
