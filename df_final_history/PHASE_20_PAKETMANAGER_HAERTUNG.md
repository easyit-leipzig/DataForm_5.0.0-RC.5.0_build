# Phase 20 – Paketmanager-Härtung

## Ziel

Der zentrale Paketimport wird als formale Vertrauensgrenze behandelt. Eine Datei darf erst nach vollständiger Vorprüfung in Vorschau oder Installation gelangen.

## Umgesetzt

- Uploadlimit standardmäßig 10 MiB
- Allowlist `.php` und `.edpkg`
- MIME-Prüfung mit `fileinfo`
- sicherer PHP-Paketkopf
- Staging unter `storage/package-imports` außerhalb des Public-Verzeichnisses
- zufällige 48-stellige Tokens und exklusive Dateierzeugung mit `fopen(..., "xb")`
- Dateirechte 0640, Verzeichnisrechte 0750
- Apache-Zugriffssperre und leere Indexdatei
- automatische Löschung abgelaufener Staging-Dateien nach 3600 Sekunden
- sichere Löschung bei Abbruch
- Begrenzung von komprimierter, dekodierter und entpackter Nutzlast
- maximale Verschachtelung und maximale Einzelzeichenkette
- maximal 50 Tabellen, 250 Felder, 250 Relationen und 5000 Seed-Zeilen
- maximal 256 KiB je CREATE-TABLE-Anweisung und 1 MiB SQL gesamt
- strenge Manifest-, Integritäts- und SHA-256-Prüfung
- nur Pakettyp `import`
- SQL-Bezeichner-Allowlist
- ausschließlich eine `CREATE TABLE`-Anweisung pro Tabelle
- Übereinstimmung zwischen Manifesttabellenname und SQL-Zieltabelle
- Zurückweisung von Mehrfachanweisungen, SQL-Kommentaren und gefährlicher DDL
- manipulierte Testpakete und automatisierter Sicherheitstest

## Konfiguration

```env
PACKAGE_MAX_UPLOAD_BYTES=10485760
PACKAGE_MAX_DECODED_BYTES=20971520
PACKAGE_MAX_JSON_BYTES=10485760
PACKAGE_STAGING_TTL_SECONDS=3600
```

Serverseitige PHP-Grenzen wie `upload_max_filesize` und `post_max_size` müssen mindestens denselben Wert erlauben. Die Anwendung akzeptiert niemals mehr als ihre eigene Grenze.

## Test

```bat
tests\package_security\run.bat
```

Erwartung: alle Sicherheitsprüfungen `PASS`.
