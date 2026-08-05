# Produktionskonfiguration – RC.5.build.0048

## PHP

- PHP 8.1 oder neuer
- Pflicht: `pdo_mysql`, `json`, `session`, `fileinfo`, `mbstring`
- für Paket-ZIP: `zip`
- `display_errors=Off`
- `log_errors=On`
- `session.use_strict_mode=1`
- `session.cookie_httponly=1`
- bei HTTPS: `session.cookie_secure=1`

## Webserver

- `.env`, `config/`, `database/`, `storage/`, `tests/` und `vendor/` nicht direkt ausliefern
- Directory Listing deaktivieren
- HTTPS erzwingen
- Uploadlimit mit `PACKAGE_MAX_UPLOAD_BYTES` abstimmen
- Webroot bevorzugt auf `public/` legen, sofern die Installation diese Betriebsart verwendet

## Dateirechte

- Quellcode nur lesbar für den Webprozess
- Schreibrechte ausschließlich für freigegebene Laufzeitverzeichnisse
- keine Schreibrechte auf `config/`, `database/migrations/` oder Anwendungscode
- Logdateien nicht in das Releasepaket übernehmen

## Reproduzierbare Prüfung

```bash
php tests/production_readiness/run.php
php tests/target_environment/run.php
```

Ein `BLOCKED` ist kein bestandener Test. Es kennzeichnet eine fehlende Zielumgebungsabhängigkeit.
