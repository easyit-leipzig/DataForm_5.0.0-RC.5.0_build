# RC.5.build.0106-WORK – Release Notes

Version: `5.0.0-RC.5.build.0106`

## Schwerpunkt

Härtung des HTTP-`Upgrade`-Headers und kontrollierte Protokollwechsel.

## Änderungen

- Neue zentrale `UpgradeHeaderPolicy`.
- Upgrade standardmäßig deaktiviert.
- Enge Allowlist und Größenbegrenzung.
- Kopplung an `Connection: upgrade`.
- Ablehnung unter HTTP/2 und HTTP/3.
- Neue automatisierte Prüfsuite und WORK-Gate-Integration.
