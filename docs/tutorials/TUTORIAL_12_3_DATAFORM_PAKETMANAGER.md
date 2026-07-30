# easyDidak – Zwischenphase 12.3: DataForm-Paketmanager

## 1. Ziel

Der Paketmanager erzeugt aus einer vollständig konfigurierten DataForm eine einzelne Datei:

```text
[dataformname].php
```

Diese Datei ist selbstinstallierend und enthält alle für den Import notwendigen Definitionen und die Installationslogik.

## 2. Aufruf

```text
Administration
→ DataForm-Paketmanager
```

Direkter Pfad:

```text
/admin/packages
```

## 3. Paketinhalt

Die erzeugte Einzeldatei enthält komprimiert und Base64-kodiert:

- sämtliche DataForm-Eigenschaften,
- sämtliche Felddefinitionen,
- Widgettypen,
- Sichtbarkeit und Pflichtfelder,
- Relationstabellen und Anzeigespalten,
- n:m-Zwischentabellenkonfigurationen,
- abhängige Auswahlfelder,
- zentrale Relationsdefinitionen,
- das vollständige `CREATE TABLE` der Zieltabelle,
- optional bis zu 500 Startdatensätze,
- eine PDO-basierte Installationsbibliothek,
- eine browserbasierte Installationsoberfläche.

Es werden keine externen Composer-Pakete benötigt.

## 4. Exportoptionen

### Tabellenschema aufnehmen

Ist die Zieltabelle auf dem Zielsystem nicht vorhanden, kann sie aus dem Paket erzeugt werden.

### Startdaten aufnehmen

Optional werden bis zu 500 Datensätze der Zieltabelle exportiert.

Diese Option sollte nur bei Demo-, Stammdaten- oder Vorlagentabellen verwendet werden.

### Bestehende DataForm ersetzen

Eine bereits vorhandene DataForm mit demselben Namen darf ersetzt werden. Ihre bisherige Feldkonfiguration wird dabei gelöscht und durch die Paketdefinition ersetzt.

Die reale Datentabelle wird nicht gelöscht.

## 5. Einspielen

```text
1. [dataformname].php hochladen
2. Datei im Browser aufrufen
3. Datenbankverbindung prüfen
4. Installationsoptionen auswählen
5. INSTALLIEREN eingeben
6. Installation ausführen
7. PHP-Datei vom Server löschen
```

Liegt das Paket direkt im Stammverzeichnis einer easyDidak-Installation, versucht es automatisch:

```text
autoload.php
EasyDidak\Core\Config
EasyDidak\Core\Database
```

zu verwenden.

Andernfalls können Host, Port, Datenbank, Benutzer und Passwort im Installer angegeben werden.

## 6. Installierte Metadaten

Der Installer erzeugt bei Bedarf:

```text
dataform_forms
dataform_fields
dataform_relations
```

Danach wird die DataForm mit einer neuen internen ID importiert. Die Felddefinitionen werden automatisch dieser neuen ID zugeordnet.

## 7. Tabelleninstallation

Fehlt die Zieltabelle, kann das im Paket enthaltene `CREATE TABLE` ausgeführt werden.

Existiert die Tabelle bereits, wird sie nicht überschrieben.

Damit kann dasselbe Formular sowohl:

- mit einer bereits vorhandenen Produktivtabelle,
- als auch als vollständige Neuinstallation

eingespielt werden.

## 8. Sicherheit

- Installation verlangt die exakte Eingabe `INSTALLIEREN`.
- PDO verwendet echte vorbereitete Anweisungen.
- Metadatentabellen und Feldnamen werden gegen Positivlisten beziehungsweise SQL-Bezeichnerregeln geprüft.
- Formular- und Feldimport laufen in einer Transaktion.
- Eine vorhandene gleichnamige DataForm wird nur nach ausdrücklicher Freigabe ersetzt.
- Die Installationsdatei soll nach erfolgreichem Import gelöscht werden.
- Datenbankpasswörter werden nicht im Paket gespeichert.

## 9. Paketformat

```text
package_format: easyDidak-dataform-package
package_version: 1.0
generator_version: RC.4.14.0
```

Das Manifest wird mit `gzip` komprimiert und in die PHP-Datei eingebettet.

## 10. Testprotokoll

### Export

1. fertige DataForm auswählen,
2. Tabellenschema aktivieren,
3. Paket erzeugen,
4. Dateiname kontrollieren,
5. PHP-Lint der exportierten Datei ausführen.

### Neuinstallation

1. leere Testdatenbank vorbereiten,
2. Paketdatei in ein Testverzeichnis kopieren,
3. im Browser aufrufen,
4. Datenbankzugang eingeben,
5. Tabellenschema installieren,
6. `INSTALLIEREN` bestätigen,
7. DataForm-Metadaten prüfen,
8. Formular im Zielsystem öffnen.

### Aktualisierung

1. Paket erneut erzeugen,
2. gleichnamige DataForm auf dem Zielsystem belassen,
3. Import ohne Ersetzen testen,
4. erwartete Blockierung prüfen,
5. Ersetzen aktivieren,
6. erneut installieren,
7. Feldkonfiguration vergleichen.

## 11. Grenzen der ersten Paketversion

Noch nicht enthalten:

- automatische Installation des gesamten easyDidak-Kerns auf einem völlig fremden System,
- mehrere DataForms in einem Paket,
- digitale Signatur,
- Versionsabhängigkeiten,
- Upgrade- und Rollback-Skripte,
- Paket-Repository,
- automatische Schema-Migration bestehender Zieltabelle,
- Export aller verknüpften Zieltabellen,
- Dateiupload-Inhalte.

Die erzeugte PHP-Datei enthält jedoch bereits alle Bibliotheken, die für den Import ihrer DataForm-Metadaten und des optionalen Zieltableschemas erforderlich sind.
