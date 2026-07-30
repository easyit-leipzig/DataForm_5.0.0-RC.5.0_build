# easyDidak – Zentraler Paketimport im Adminbereich

## 1. Ziel

RC.4.24.0 verlagert den Import von easyDidak-Paketen in den geschützten Administrationsbereich.

Importpakete müssen nicht mehr einzeln auf den Server geladen und als PHP-Datei im Browser ausgeführt werden. Stattdessen werden sie hochgeladen, als Textdatei gelesen, dekodiert, geprüft, als Vorschau angezeigt und anschließend kontrolliert installiert.

## 2. Neuer Bestandteil

```text
app/Modules/DataForm/PackageImportManager.php
```

Der Manager übernimmt:

- sicheren Upload,
- Paketdekodierung,
- Manifestprüfung,
- SHA-256-Integritätsprüfung,
- Pakettypprüfung,
- Konfliktanalyse,
- Tabellenanlage,
- DataForm-Installation,
- Datenimport,
- Installationsprotokoll,
- Rollback-Schlüsselerzeugung.

## 3. Neue Adminrouten

```text
POST /admin/packages/import-preview
POST /admin/packages/import-install
POST /admin/packages/import-cancel
```

## 4. Uploadschutz

Zulässige Paketgröße:

```text
1 Byte bis 25 MB
```

Die hochgeladene Datei wird nicht eingebunden und nicht ausgeführt.

Der Importmanager sucht ausschließlich nach der eingebetteten easyDidak-Paketnutzlast, dekodiert sie und prüft anschließend:

```text
Manifest-Schema
Manifestversion
Pakettyp
Nutzlast-SHA-256
Manifest-SHA-256
```

Nur Pakete des Typs:

```text
import
```

werden akzeptiert.

Standalone-Pakete werden zurückgewiesen.

## 5. Zwischenspeicherung

Nach erfolgreicher Prüfung wird das Paket unter einem zufälligen Token abgelegt:

```text
storage/package-imports/[48-stelliges Token].package
```

Die Datei erhält keine ausführbare PHP-Endung.

Das Token besteht aus:

```php
bin2hex(random_bytes(24))
```

## 6. Importvorschau

Vor der Installation zeigt die Administration:

- ursprünglichen Dateinamen,
- Dateigröße,
- Datei-SHA-256,
- Paket-ID,
- Generatorversion,
- Anzahl der DataForms,
- Anzahl der Felder,
- Anzahl der Relationen,
- Anzahl der Tabellen,
- erkannte Konflikte,
- geplante Tabellenaktionen.

## 7. Konfliktarten

```text
blocking
replaceable
warning
```

Eine Installation mit `blocking`-Konflikt wird nicht freigegeben.

## 8. Installationsoptionen

```text
Fehlende Paket- und Abhängigkeitstabellen anlegen
Gleichnamige DataForm ersetzen
```

Zusätzlich muss der Benutzer ausdrücklich:

```text
INSTALLIEREN
```

eingeben.

## 9. Installationsablauf

```text
1. gespeichertes Paket erneut lesen
2. Manifest erneut prüfen
3. SHA-256 erneut prüfen
4. Vorschau erneut berechnen
5. blockierende Konflikte ausschließen
6. fehlende Tabellen anlegen
7. bestehende DataForm sichern
8. DataForm und Felder installieren
9. Relationen ergänzen
10. Paketdaten mit INSERT IGNORE einspielen
11. Installationsprotokoll schreiben
12. Rollback-Schlüssel anzeigen
13. temporäre Paketdatei löschen
```

## 10. Installationsprotokoll

Die zentrale Installation verwendet weiterhin:

```text
dataform_package_installations
```

Gespeichert werden unter anderem:

- Paket-ID,
- Paketversion,
- Manifestversion,
- Vorschau,
- Ergebnis,
- Fehler,
- Sicherungsdaten,
- Rollback-Schlüssel.

## 11. Rollback-Schlüssel

Nach erfolgreicher Installation zeigt die Administration:

```text
Installationsprotokoll-ID
neue DataForm-ID
Anzahl neu erzeugter Tabellen
Rollback-Schlüssel
```

Der Schlüssel muss außerhalb der Anwendung sicher aufbewahrt werden.

## 12. Abbruch

Ein vorbereiteter Import kann mit:

```text
Vorbereiteten Import verwerfen
```

aus der Sitzung entfernt werden.

Die nicht mehr benötigte Paketdatei wird nach erfolgreicher Installation automatisch gelöscht.

## 13. Sicherheitsgrenzen

Die zentrale Adminfunktion setzt voraus, dass der Administrationsbereich bereits durch die vorhandene Anmeldung und Rollenprüfung geschützt ist.

Für produktive Systeme sollten zusätzlich gelten:

- Uploadverzeichnis außerhalb des öffentlichen Webroots,
- serverseitiges Verbot der PHP-Ausführung im Uploadverzeichnis,
- regelmäßige Bereinigung abgebrochener Paketdateien,
- vollständiges Datenbankbackup vor großen Importen,
- Größenbegrenzung auch auf Webserver- und PHP-Ebene.

## 14. Testprotokoll

### Gültiges Importpaket

1. Paket auswählen.
2. Vorschau aufrufen.
3. Manifest- und Dateidaten prüfen.
4. `INSTALLIEREN` eingeben.
5. Installation ausführen.
6. DataForm, Felder und Tabellen kontrollieren.
7. Installationsprotokoll-ID prüfen.

### Standalone-Paket

Erwartung:

```text
Nur easyDidak-Importpakete können zentral importiert werden.
```

### Verändertes Paket

Erwartung:

```text
SHA-256-Integritätsprüfung fehlgeschlagen.
```

### Gleichnamige DataForm

Erwartung:

```text
replaceable
```

Ohne aktivierte Ersetzung wird die Installation abgebrochen.

### Gleicher Name, andere Tabelle

Erwartung:

```text
blocking
```

### Zu große Datei

Erwartung:

```text
Die Paketdatei muss zwischen 1 Byte und 25 MB groß sein.
```

## 15. Einordnung

Damit ist Punkt 10 umgesetzt:

```text
Paketimport als zentrale Adminfunktion statt Einzeldatei-Installer
```

Der nächste Schritt ist Punkt 11:

```text
Zentrale Rollback-Verwaltung und Installationshistorie im Adminbereich
```
