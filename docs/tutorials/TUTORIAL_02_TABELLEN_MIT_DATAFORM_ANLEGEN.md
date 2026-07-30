# easyDidak – Tutorial 2  
## Tabellen mit dem DataForm-Modul anlegen

## 1. Ziel dieses Schrittes

Nach Abschluss der Installation soll easyDidak nicht nur eine feste Datenbankstruktur verwenden. Über die Administration müssen neue Tabellen angelegt werden können. Dabei wird nicht direkt aus dem Controller heraus SQL erzeugt. Die Tabellenfunktionen werden in einem eigenen **DataForm-Modul** gekapselt.

Der Ablauf lautet:

```text
Adminoberfläche
    ↓
TableController
    ↓
DataForm
    ↓
SchemaEditor und TableManager
    ↓
PDO-Verbindung
    ↓
Datenbank easy_didak
```

## 2. Neue Bestandteile

```text
app/
├── Controllers/
│   └── TableController.php
├── Modules/
│   └── DataForm/
│       ├── DataForm.php
│       ├── SchemaEditor.php
│       └── TableManager.php
└── Views/
    └── admin/
        └── tables/
            ├── create.php
            └── index.php
```

## 3. Aufgaben des DataForm-Moduls

### DataForm.php

`DataForm` ist der zentrale Einstiegspunkt. Die Adminoberfläche verwendet nicht unmittelbar PDO und führt kein frei zusammengesetztes SQL aus.

```php
$dataForm = new DataForm();
$tables = $dataForm->tables()->listTables();
$dataForm->schema()->createTable($tableName, $fields);
```

### TableManager.php

Der `TableManager` liest die vorhandenen Tabellen der aktuell verbundenen Datenbank aus `information_schema`.

### SchemaEditor.php

Der `SchemaEditor` legt neue Tabellen an. Er übernimmt:

- Prüfung des Tabellen- und Feldnamens,
- Positivliste erlaubter Datentypen,
- Prüfung von Länge und DECIMAL-Präzision,
- Erkennung doppelter Felder,
- Transaktion und Rollback bei Fehlern,
- Festlegung auf InnoDB und `utf8mb4_unicode_ci`.

## 4. Aufruf der Tabellenverwaltung

Nach Austausch beziehungsweise Ergänzung der Dateien wird folgende Adresse geöffnet:

```text
http://localhost/easy_didak/admin
```

Dort befindet sich die neue Schaltfläche:

```text
Tabellen verwalten
```

Direkter Aufruf:

```text
http://localhost/easy_didak/admin/tables
```

## 5. Eine Tabelle anlegen

Über:

```text
Neue Tabelle anlegen
```

wird das Formular geöffnet.

Beispiel:

```text
Tabellenname: subjects
```

Startfelder:

| Feldname | Datentyp | Länge | NULL |
|---|---:|---:|---:|
| name | VARCHAR | 150 | nein |
| description | TEXT | – | ja |
| active | TINYINT | – | nein |

Das DataForm-Modul erzeugt daraus sinngemäß:

```sql
CREATE TABLE `subjects`
(
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL DEFAULT NULL,
    `active` TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`)
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;
```

## 6. Sicherheitsregeln

Tabellen- und Feldnamen dürfen nur enthalten:

```text
A–Z
a–z
0–9
_
```

Das erste Zeichen muss ein Buchstabe oder Unterstrich sein.

Erlaubte Datentypen:

```text
VARCHAR
TEXT
INT
BIGINT
DECIMAL
DATE
DATETIME
TINYINT
```

Beliebige SQL-Typen oder SQL-Fragmente werden nicht aus dem Browser übernommen.

## 7. Prüfung

Nach dem Absenden wird auf die Tabellenübersicht zurückgeleitet. Dort muss die neue Tabelle erscheinen.

Zusätzliche Prüfung in phpMyAdmin:

```text
easy_didak
→ Struktur
→ subjects
```

## 8. Aktueller Funktionsumfang

Umgesetzt:

- vorhandene Tabellen anzeigen,
- neue Tabellen anlegen,
- mehrere Startfelder definieren,
- zusätzliche Feldzeilen im Browser ergänzen,
- CSRF-Prüfung,
- serverseitige Validierung,
- sichere Bezeichner,
- feste Typ-Positivliste,
- Fehlermeldung ohne unkontrollierten SQL-Import.

Noch nicht Bestandteil dieses Schrittes:

- bestehende Tabelle bearbeiten,
- Felder nachträglich ergänzen oder ändern,
- Indizes und Relationen,
- automatische CRUD-Formulare,
- DataForm-Feldtypen wie `val_select`, `val_img` und `val_date`.

Diese Funktionen folgen schrittweise in den nächsten Tutorials.
