# Änderungsprotokoll

## 4.0.0-RC.5.0-pre6 – 30.07.2026

### Hinzugefügt

- reproduzierbarer Release-Build mit Ausschlussregeln,
- Datei- und Release-Prüfsummen,
- Release-Manifest,
- Sicherheits-, Upgrade- und Supportdokumentation,
- automatisierte Build-Validierung,
- abschließendes Freigabeprotokoll für XAMPP und MariaDB.

### Konsolidiert

- Phase 18: Anmeldung, Rollen, Routenschutz, Installer-Lock und Audit-Log,
- Phase 19: Clean-, Demo-, Upgrade- und Rollback-Datenbankpfad,
- Phase 20: sichere Paketannahme und strenger Manifest-/SQL-Validator,
- Phase 21: Routen-, CSRF-, Fehler-, Logging- und Sicherheitsheaderprüfung.

### Sicherheit

- echte `.env` und `.git` werden vom Build ausgeschlossen,
- Laufzeitlogs, Cache-, Upload- und Staging-Inhalte werden nicht veröffentlicht,
- Produktionsvorlage verwendet deaktivierten Debugmodus und sichere Sessions.

### Noch offen

Die endgültige Kennung `4.0.0-RC.5.0` wird erst nach dem dokumentierten Browser- und MariaDB-Abnahmelauf gesetzt.
