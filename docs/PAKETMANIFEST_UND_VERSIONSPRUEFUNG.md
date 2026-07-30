# easyDidak – Paketmanifest und Versionsprüfung

## 1. Ziel

Mit RC.4.20.0 erhält jedes neu erzeugte Import- und Standalone-Paket einen verbindlichen Manifestumschlag.

Vor einer Installation werden Format, Integrität und technische Kompatibilität geprüft. Erst nach erfolgreicher Vorprüfung darf das Paket Tabellen, Daten oder DataForm-Metadaten verändern.

## 2. Neuer Bestandteil

```text
app/Modules/DataForm/PackageManifest.php
```

Die Klasse erzeugt:

- eine eindeutige Paket-ID,
- ein versioniertes Manifest,
- technische Mindestanforderungen,
- eine Fähigkeitsübersicht,
- Inhaltszähler,
- SHA-256-Prüfsummen.

## 3. Manifeststruktur

```text
manifest
├── schema
├── schema_version
├── package_id
├── package_type
├── package_version
├── generator
├── created_at
├── requirements
├── capabilities
└── contents

payload

integrity
├── algorithm
├── canonicalization
├── payload_sha256
└── manifest_sha256
```

## 4. Manifestversion

```text
schema: easyDidak.package-manifest
schema_version: 2.0
```

Pakete mit einer anderen oder fehlenden Manifestversion werden abgewiesen.

## 5. Paketarten

```text
import
standalone
```

Der Pakettyp wird im Manifest festgelegt. Ein Importinstaller akzeptiert kein Standalone-Paket und ein Standalone-Installer kein Importpaket.

## 6. Paket-ID

Die Paket-ID wird aus folgenden Angaben abgeleitet:

```text
Pakettyp
DataForm-Name
Haupttabelle
```

Dafür wird SHA-256 verwendet und ein stabiler 32-stelliger Identifikator erzeugt.

## 7. Integritätsprüfung

Geprüft werden getrennt:

```text
payload_sha256
manifest_sha256
```

Vor der Prüfsummenbildung werden Arrays rekursiv nach Schlüsseln sortiert. Listen behalten ihre Reihenfolge.

Verfahren:

```text
recursive-key-sort-json-v1
```

Dadurch liefern inhaltlich gleiche assoziative Strukturen unabhängig von ihrer ursprünglichen Schlüsselreihenfolge dieselbe Prüfsumme.

## 8. Technische Anforderungen

### PHP

```text
Mindestversion: 8.2.0
```

Erforderliche Erweiterungen:

```text
pdo
pdo_mysql
json
zlib
```

### Datenbank

```text
MariaDB mindestens 10.4.0
MySQL mindestens 8.0.0
```

Der Installer liest die tatsächliche Serverversion über:

```php
PDO::ATTR_SERVER_VERSION
```

### easyDidak-Importpaket

```text
mindestens RC.4.17.0
kleiner als RC.5.0.0
```

Diese Prüfung gilt nur für Importpakete. Standalone-Pakete benötigen keine easyDidak-Installation.

## 9. Generatorversion

Neu erzeugte Pakete enthalten:

```text
RC.4.20.0
```

Die Anwendungsversion ist außerdem in:

```text
config/app.php
```

unter:

```text
app.version
```

hinterlegt.

## 10. Fähigkeiten

Das Manifest beschreibt unter anderem:

```text
standalone_runtime
recursive_dependencies
seed_data
dependency_data
relations
many_to_many_metadata
dependent_select_metadata
```

Damit kann ein Installer beziehungsweise eine spätere Paketvorschau erkennen, welche Funktionen und Metadaten im Paket enthalten sind.

## 11. Inhaltszähler

Gespeichert werden:

```text
forms
fields
relations
tables
cycles
seed_rows
```

Diese Werte dienen der Paketvorschau und der späteren Importprüfung.

## 12. Installationsreihenfolge

Vor jeder Datenbankänderung erfolgt:

```text
1. Paket dekodieren
2. Manifeststruktur prüfen
3. Pakettyp prüfen
4. Manifestversion prüfen
5. SHA-256-Prüfsummen prüfen
6. PHP-Version prüfen
7. PHP-Erweiterungen prüfen
8. easyDidak-Version prüfen, falls Importpaket
9. Datenbankverbindung herstellen
10. Datenbankversion prüfen
11. Installation ausführen
```

## 13. Blockierte Fälle

Die Installation wird abgebrochen bei:

- beschädigter Base64- oder GZIP-Nutzlast,
- ungültigem JSON,
- fehlendem Manifest,
- falschem Pakettyp,
- nicht unterstützter Manifestversion,
- abweichender Nutzlast-Prüfsumme,
- abweichender Manifest-Prüfsumme,
- zu alter PHP-Version,
- fehlender PHP-Erweiterung,
- zu alter MariaDB-/MySQL-Version,
- nicht unterstützter easyDidak-Version.

## 14. Integritätsgrenze

SHA-256 erkennt unbeabsichtigte Beschädigungen und nachträgliche Veränderungen.

Die Prüfsumme ist noch keine digitale Signatur. Eine Person, die den Paketinhalt bewusst verändert und anschließend beide Prüfsummen neu berechnet, kann ein formal konsistentes, aber nicht authentisches Paket erzeugen.

Eine kryptografische Signatur mit privatem und öffentlichem Schlüssel ist daher ein eigener späterer Sicherheitsschritt.

## 15. Testfälle

### Unverändertes Paket

Erwartung:

```text
Manifestprüfung erfolgreich
Integritätsprüfung erfolgreich
Installation freigegeben
```

### Einzelnes Zeichen im eingebetteten Paket ändern

Erwartung:

```text
Integritätsprüfung fehlgeschlagen
keine Datenbankänderung
```

### Manifestversion auf 3.0 ändern

Erwartung:

```text
Paketmanifest ungültig oder inkompatibel
```

### PHP-Erweiterung aus Anforderung ergänzen, die nicht installiert ist

Erwartung:

```text
Erforderliche PHP-Erweiterung fehlt
```

### Import in easyDidak RC.4.16.0

Erwartung:

```text
easyDidak-Version zu alt
```

### Import in easyDidak RC.5.x

Erwartung:

```text
Paket für diese Hauptversion nicht freigegeben
```

### MariaDB 10.3

Erwartung:

```text
Datenbankversion erfüllt Mindestanforderung nicht
```

## 16. Einordnung

Damit ist Punkt 6 der Phase-12-Abschlussliste umgesetzt:

```text
Paketmanifest und Versionsprüfung
```

Der nächste Schritt ist Punkt 7:

```text
SHA-256-Integrität als Paketregister und Exportnachweis ausbauen
```
