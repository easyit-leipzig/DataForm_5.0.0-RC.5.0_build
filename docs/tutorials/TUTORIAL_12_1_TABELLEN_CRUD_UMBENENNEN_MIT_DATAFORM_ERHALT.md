# easyDidak – Zwischenphase 12.1: Tabellen-CRUD und sicheres Umbenennen

## 1. Anlass

Vor Phase 13 fehlte in der Tabellenübersicht eine vollständige CRUD-Verwaltung auf Tabellenebene.

Besonders wichtig war:

```text
Tabelle umbenennen
DataForms trotzdem erhalten
Relationsdefinitionen trotzdem erhalten
```

Diese Zwischenphase ergänzt deshalb die Tabellenansicht um:

```text
Create: neue Tabelle anlegen
Read: Tabelle und Struktur anzeigen
Update: Tabelle sicher umbenennen
Delete: Tabelle kontrolliert löschen
```

## 2. Aufruf

```text
Administration
→ Tabellenverwaltung
```

In jeder nicht internen Tabelle stehen jetzt:

```text
Anzeigen
Umbenennen
Löschen
```

Interne Tabellen mit dem Präfix `dataform_` sind gegen Umbenennen und Löschen gesperrt.

## 3. Sicheres Umbenennen

Beim Umbenennen wird zuerst die reale Tabelle mit `RENAME TABLE` umbenannt.

Danach werden folgende Metadaten aktualisiert:

```text
dataform_forms.table_name

dataform_relations.source_table
dataform_relations.target_table
dataform_relations.junction_table

dataform_fields.relation_table
dataform_fields.junction_table
```

Damit bleiben erhalten:

- alle DataForms der Tabelle,
- Feldkonfigurationen,
- Datensätze,
- 1:1- und 1:n-Relationen,
- n:m-Relationen,
- Zwischentabellenverweise,
- abhängige Auswahlfelder, soweit diese keine festen Tabellennamen enthalten.

## 4. Fehlerbehandlung

MariaDB/MySQL behandeln `RENAME TABLE` als DDL-Befehl. Eine normale Transaktion kann diese physische Umbenennung nicht zuverlässig zurückrollen.

Deshalb verwendet easyDidak eine kompensierende Strategie:

```text
1. Tabelle physisch umbenennen
2. Metadaten in einer DML-Transaktion aktualisieren
3. bei Fehlern Metadaten zurückrollen
4. anschließend physische Rückbenennung versuchen
```

Falls selbst die Rückbenennung scheitert, wird eine deutliche Fehlermeldung mit beiden Ursachen ausgegeben.

## 5. Verwendungsprüfung

Vor dem Umbenennen zeigt die Oberfläche an:

- Anzahl der DataForms,
- Verwendung als Haupttabelle,
- Verwendung als Zieltabelle,
- Verwendung als n:m-Zwischentabelle,
- DataForm-Feldrelationen,
- DataForm-Zwischentabellenverweise.

Nach erfolgreicher Umbenennung meldet easyDidak die Anzahl aktualisierter Metadatenverweise.

## 6. Kontrolliertes Löschen

Eine Tabelle mit bestehenden DataForm- oder Relationsverweisen wird standardmäßig nicht gelöscht.

Erst nach:

```text
exakter Eingabe des Tabellennamens
+
ausdrücklicher Aktivierung der Metadatenbereinigung
```

werden:

- zugehörige DataForm-Felder,
- zugehörige DataForms,
- zentrale Relationsdefinitionen

entfernt beziehungsweise externe Feldrelationen bereinigt.

Danach wird die reale Tabelle gelöscht.

## 7. Was beim Löschen nicht automatisch geschieht

Andere physische Tabellen werden nicht gelöscht.

Insbesondere wird eine referenzierte n:m-Zwischentabelle nicht automatisch zusammen mit einer Haupt- oder Zieltabelle gelöscht, sofern sie nicht selbst die ausgewählte zu löschende Tabelle ist.

## 8. Test: Umbenennen

1. Tabelle `courses` mit Datensätzen anlegen.
2. DataForm für `courses` anlegen.
3. Relation mit `courses` als Haupttabelle anlegen.
4. Tabellenverwaltung öffnen.
5. `courses` in `learning_courses` umbenennen.
6. Tabellenübersicht kontrollieren.
7. DataForm öffnen.
8. Datensätze anzeigen und bearbeiten.
9. Relationsprüfung ausführen.
10. n:m-Zuordnungen testen.

Erwartung:

```text
Die DataForm zeigt weiterhin dieselben Datensätze.
dataform_forms.table_name lautet learning_courses.
Relationsdefinitionen verwenden learning_courses.
```

## 9. Test: Löschen

1. Testtabelle mit DataForm anlegen.
2. Löschen ohne Metadatenbereinigung versuchen.
3. Blockierung prüfen.
4. Löschseite erneut öffnen.
5. Metadatenbereinigung aktivieren.
6. Tabellennamen exakt bestätigen.
7. Löschung durchführen.
8. DataForms und Relationen prüfen.

## 10. Neue Routen

```text
GET  /admin/tables/rename
POST /admin/tables/update-table
GET  /admin/tables/delete
POST /admin/tables/destroy-table
```

## 11. Geänderte Dateien

```text
app/Modules/DataForm/TableManager.php
app/Controllers/TableController.php
app/Views/admin/tables/index.php
app/Views/admin/tables/rename.php
app/Views/admin/tables/delete.php
index.php
assets/css/app.css
```

## 12. Einordnung

Diese Zwischenphase schließt die Lücke in der Tabellenverwaltung. Erst danach sollte Phase 13 mit Validierungsregeln, Geschäftslogik und Workflows beginnen.
