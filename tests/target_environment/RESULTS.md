# Zielumgebungs-Gesamtlauf RC.5.build.0084

- Bestanden: **5**
- Fehlgeschlagen: **0**
- Blockiert: **3**

| Status | Prüfschritt | Exit-Code |
|---|---|---:|
| PASS | Systemvoraussetzungen | 0 |
| PASS | Produktionskonfiguration | 0 |
| BLOCKED | Datenbankabnahme-Vorbereitung | 3 |
| BLOCKED | Datenbank-Preflight | 3 |
| PASS | Browser-Smoke-Test | 0 |
| PASS | Freigabe-/Nachweiskette | 0 |
| PASS | Paketintegrität | 0 |
| BLOCKED | Neuinstallation, Upgrade und Rollback | 3 |

## Ausgaben

### Systemvoraussetzungen

```text
[OK] Zusammenfassung vorhanden
[OK] Mindestens 20 Systemprüfungen
[OK] ext-zip wird geprüft
[OK] pdo_mysql wird geprüft
[OK] fileinfo wird geprüft
[OK] PowerShell-ZIP-Fallback vorhanden
[OK] Batch startet PowerShell-Fallback
[OK] Staging-Modus vorhanden
[OK] Versionsstand mindestens Phase 23
```

### Produktionskonfiguration

```text
[PASS] PHP-Erweiterung json
[PASS] PHP-Erweiterung session
[PASS] PHP-Erweiterung pdo
[PASS] PHP-Erweiterung fileinfo
[BLOCKED] PHP-Erweiterung mbstring: In der Zielumgebung aktivieren.
[BLOCKED] PHP-Erweiterung pdo_mysql: Für MySQL/MariaDB-Zieltests erforderlich.
[BLOCKED] PHP-Erweiterung zip: Für ZIP-Paketverwaltung erforderlich.
[PASS] PHP-Version >= 8.1: 8.4.16
[PASS] .env.example vorhanden
[PASS] Keine produktive .env im Paket
[PASS] Laufzeitverzeichnis storage
[PASS] Laufzeitverzeichnis storage/logs
[PASS] Laufzeitverzeichnis storage/cache
[BLOCKED] Laufzeitverzeichnis storage/sessions: In Zielumgebung anlegen und nur dem PHP-Prozess Schreibrechte geben.
[PASS] Keine Geheimnis-/Backup-/VCS-Dateien
[WARN] PHP-Konfiguration display_errors: Ist=; empfohlen=0
[PASS] PHP-Konfiguration log_errors: Ist=1; empfohlen=1
[WARN] PHP-Konfiguration session.use_strict_mode: Ist=0; empfohlen=1
[WARN] PHP-Konfiguration session.cookie_httponly: Ist=; empfohlen=1
```

### Datenbankabnahme-Vorbereitung

```text
[PASS] database/releases/phase19/clean_schema.sql
[PASS] database/releases/phase19/demo_data.sql
[PASS] database/releases/phase19/rc4_baseline.sql
[PASS] database/releases/phase19/upgrade_rc4_to_rc5.sql
[PASS] database/releases/phase19/rollback_rc5_to_rc4.sql
[PASS] Sicheres Testdatenbank-Präfix
[BLOCKED] Explizite Freigabe destruktiver Testdatenbanken
```

### Datenbank-Preflight

```text
[PASS] PHP-Version: 8.4.16
[PASS] PDO: geladen
[BLOCKED] PDO MySQL: fehlt
[BLOCKED] Datenbankverbindung: pdo_mysql fehlt; Verbindung nicht geprüft.
```

### Browser-Smoke-Test

```text
{"status": "passed", "passed": 4, "total": 4, "results": [{"path": "/", "ok": true, "status": 200, "bytes": 799}, {"path": "/install/", "ok": true, "status": 200, "bytes": 1533}, {"path": "/login", "ok": true, "status": 200, "bytes": 902}, {"path": "/admin", "ok": true, "status": 200, "bytes": 57120}]}
```

### Freigabe-/Nachweiskette

```text
{"status":"passed","passed":51,"total":51}
```

### Paketintegrität

```text
{"status":"passed","passed":9,"total":9,"files":867,"manifest_sha256":"c5a419e5f4ff5e4523054ae0f8cc251fee110f3db01a648ccf2e5b92e6c99926"}
```

### Neuinstallation, Upgrade und Rollback

```text
pdo_mysql fehlt. Zieltest nicht ausgeführt.
```
