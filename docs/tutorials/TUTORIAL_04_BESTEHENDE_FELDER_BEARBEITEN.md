# easyDidak – Phase 4
## Bestehende Tabellenfelder mit dem DataForm-Modul bearbeiten

## Ziel

Phase 4 erweitert die bisherige Feldverwaltung. Ein vorhandenes, nicht geschütztes Feld kann nun geändert werden. Die Änderung wird nicht direkt in der View ausgeführt, sondern durchläuft weiterhin die DataForm-Schichten.

```text
Tabellenstruktur
→ Bearbeiten
→ TableController
→ DataForm
→ SchemaReader / SchemaEditor
→ ALTER TABLE ... CHANGE COLUMN
```

## Funktionsumfang

Bearbeitbar sind:

- Feldname,
- Datentyp,
- VARCHAR-Länge beziehungsweise DECIMAL-Präzision,
- NULL-Eigenschaft,
- Standardwert,
- Position innerhalb der Tabelle.

Das Primärschlüsselfeld `id` und andere Primärschlüsselfelder sind geschützt.

## Neue Routen

```text
GET  /admin/tables/edit-field
POST /admin/tables/update-field
```

## Neue Datei

```text
app/Views/admin/tables/edit-field.php
```

## Erweiterte Dateien

```text
app/Controllers/TableController.php
app/Modules/DataForm/SchemaReader.php
app/Modules/DataForm/SchemaEditor.php
app/Views/admin/tables/show.php
index.php
```

## Aufruf

```text
http://localhost/easy_didak/admin/tables
```

1. Tabelle auswählen.
2. Beim gewünschten Feld `Bearbeiten` anklicken.
3. Eigenschaften ändern.
4. `Feldänderung mit DataForm speichern` anklicken.

## Technische Umsetzung

Der SchemaEditor erzeugt kontrolliert eine Anweisung nach diesem Prinzip:

```sql
ALTER TABLE `subjects`
CHANGE COLUMN `name` `subject_name` VARCHAR(200) NOT NULL;
```

Tabellen- und Feldnamen werden ausschließlich nach einer Positivregel zugelassen. Datentypen stammen aus einer festen Liste. Positionen werden gegen `information_schema.COLUMNS` geprüft.

## Sicherheit und Grenzen

Ein Typwechsel ist eine reale Schemaänderung. Er kann scheitern oder Daten verändern. Beispiele:

- `VARCHAR(255)` auf `VARCHAR(20)` kann Inhalte kürzen.
- Text lässt sich nicht immer in eine Zahl umwandeln.
- `NULL` auf `NOT NULL` scheitert, wenn NULL-Werte vorhanden sind.

Deshalb ist vor produktiven Schemaänderungen eine Datenbanksicherung erforderlich. Phase 4 löscht keine Felder und verändert keine Primärschlüssel.

## Prüfschritte

1. Beispieltabelle `subjects` öffnen.
2. Feld `name` bearbeiten.
3. Länge von 150 auf 200 ändern.
4. Speichern.
5. Tabellenstruktur erneut prüfen.
6. Kontrolle in phpMyAdmin durchführen.

## Nächste Phase

Phase 5 kann Indizes, eindeutige Felder und kontrollierte Löschvorgänge mit zusätzlicher Bestätigung ergänzen.
