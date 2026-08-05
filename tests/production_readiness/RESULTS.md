# Produktionsbereitschaft RC.5.build.0048

- Bestanden: **12**
- Fehlgeschlagen: **0**
- Blockiert durch Zielumgebung: **4**
- Warnungen: **3**

| Status | Prüfung | Detail |
|---|---|---|
| PASS | PHP-Erweiterung json |  |
| PASS | PHP-Erweiterung session |  |
| PASS | PHP-Erweiterung pdo |  |
| PASS | PHP-Erweiterung fileinfo |  |
| BLOCKED | PHP-Erweiterung mbstring | In der Zielumgebung aktivieren. |
| BLOCKED | PHP-Erweiterung pdo_mysql | Für MySQL/MariaDB-Zieltests erforderlich. |
| BLOCKED | PHP-Erweiterung zip | Für ZIP-Paketverwaltung erforderlich. |
| PASS | PHP-Version >= 8.1 | 8.4.16 |
| PASS | .env.example vorhanden |  |
| PASS | Keine produktive .env im Paket |  |
| PASS | Laufzeitverzeichnis storage |  |
| PASS | Laufzeitverzeichnis storage/logs |  |
| PASS | Laufzeitverzeichnis storage/cache |  |
| BLOCKED | Laufzeitverzeichnis storage/sessions | In Zielumgebung anlegen und nur dem PHP-Prozess Schreibrechte geben. |
| PASS | Keine Geheimnis-/Backup-/VCS-Dateien |  |
| WARN | PHP-Konfiguration display_errors | Ist=; empfohlen=0 |
| PASS | PHP-Konfiguration log_errors | Ist=1; empfohlen=1 |
| WARN | PHP-Konfiguration session.use_strict_mode | Ist=0; empfohlen=1 |
| WARN | PHP-Konfiguration session.cookie_httponly | Ist=; empfohlen=1 |
