# easyDidak – Phase 3
## Tabellenstruktur anzeigen und Felder ergänzen

## Ziel

In Phase 3 wird das DataForm-Modul um die Bearbeitung bestehender Tabellen erweitert. Vorhandene Tabellen können geöffnet, ihre Spalten gelesen und neue Felder kontrolliert ergänzt werden.

## Neue Funktionen

- Tabellenname in der Übersicht anklicken
- vollständige Spaltenstruktur anzeigen
- Feldname, SQL-Typ, NULL-Eigenschaft, Standardwert, Schlüssel und Zusatzattribute lesen
- neues Feld über DataForm ergänzen
- Feldposition nach einer bestehenden Spalte bestimmen
- Standardwerte validieren
- doppelte Feldnamen verhindern

## Neue Modulklasse

```text
app/Modules/DataForm/SchemaReader.php
```

Der `SchemaReader` liest ausschließlich Metadaten der aktuell verbundenen Datenbank. Tabellen werden vor jeder Strukturabfrage gegen `information_schema` geprüft.

## DataForm-Ablauf

```text
Tabellenübersicht
  → Tabellenstruktur
  → Feld ergänzen
  → TableController
  → DataForm
  → SchemaEditor::addField()
  → ALTER TABLE ... ADD COLUMN
```

## Aufruf

```text
http://localhost/easy_didak/admin/tables
```

In der Übersicht wird der Tabellenname angeklickt. Anschließend erscheint die Schaltfläche `Neues Feld ergänzen`.

## Beispiel

Für die Tabelle `subjects` kann ergänzt werden:

| Eigenschaft | Wert |
|---|---|
| Feldname | sort_order |
| Datentyp | INT |
| Länge | leer |
| Standardwert | 0 |
| Position | nach active |
| NULL | nein |

Das Modul erzeugt sinngemäß:

```sql
ALTER TABLE `subjects`
ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0 AFTER `active`;
```

## Sicherheitsregeln

- Tabellen und Felder müssen in der aktuellen Datenbank existieren.
- Bezeichner werden nur aus Buchstaben, Zahlen und Unterstrichen akzeptiert.
- SQL-Typen stammen ausschließlich aus einer Positivliste.
- Positionsfelder werden gegen `information_schema.COLUMNS` geprüft.
- Standardwerte werden typabhängig validiert.
- DDL-Befehle werden nicht in PDO-Transaktionen eingeschlossen.

## Noch nicht enthalten

- bestehende Felder umbenennen
- Datentypen bestehender Felder ändern
- Felder löschen
- Indizes und Relationen
- automatische CRUD-Formulare

Diese Funktionen werden in den folgenden Phasen getrennt ergänzt, damit jede Schemaänderung nachvollziehbar und testbar bleibt.
