# DataForm RC.5.build.0124 – Gesamt-BAT

## Zweck

Die Datei `XAMPP_GESAMTABNAHME_BUILD_0124.bat` führt die vollständige technische XAMPP-/MariaDB-Abnahme in einem Lauf aus.

## Vorbereitung

1. Paket nach `D:\xampp\htdocs\DataForm_5.0.0-RC.5.build.0124-CONSOLIDATION` entpacken.
2. `.env.target.example` nach `.env.target` kopieren oder die BAT einmal starten.
3. In `.env.target` das sichere Testpräfix kontrollieren und `EASYDIDAK_TEST_ALLOW_DESTRUCTIVE=YES` setzen.
4. Apache und MySQL im XAMPP-Control-Panel starten.

## Start

```bat
XAMPP_GESAMTABNAHME_BUILD_0124.bat
```

## Automatische Prüfungen

- Clean-Installation
- Demo-Daten
- RC.4→RC.5-Upgrade
- Rollback und erneutes Upgrade
- Schemaidentität
- Browser-`.env`
- Code-/Schema-Abgleich einschließlich Passwortaktions-Tabellen
- Paketintegrität
- Acceptance-Gate

## Browseranmeldung

- Benutzer: `admin.demo`
- Passwort: `admin`

Beim ersten Login kann die Anwendung wegen der Sicherheitsrichtlinie eine Passwortänderung verlangen. Das neue Passwort muss mindestens 12 Zeichen besitzen und darf keinem der letzten fünf Passwörter entsprechen.
