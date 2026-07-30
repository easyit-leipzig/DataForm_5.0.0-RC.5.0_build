# easyDidak – Konsolidierte Migration Phase 12

## Datei

```text
database/migrations/2026_07_28_phase_12_complete.sql
```

Zusätzlicher Einzel-Download:

```text
migration_phase_12_complete.sql
```

## Zweck

Das Skript fasst die bisher verteilten Schemaänderungen der Phase 12 in einer einzigen Migration zusammen.

Es ergänzt beziehungsweise erzeugt:

```text
dataform_forms
dataform_fields
dataform_relations
view_dataform_phase12_status
```

## Enthaltene Phase-12-Erweiterungen

### DataForm-Eigenschaften

```text
form_title
submit_label
success_message
records_per_page
css_class
show_description
allow_create
allow_update
allow_delete
```

### Feldrelationen

```text
relation_table
relation_value_column
relation_label_column
empty_option_label
junction_table
junction_local_column
junction_target_column
dependency_parent_field
dependency_filter_column
```

### Zentrale Relationen

```text
source_table
source_field
relation_type
target_table
target_value_column
target_label_column
junction_table
junction_source_column
junction_target_column
widget_type
empty_option_label
is_active
```

## Eigenschaften des Skripts

- mehrfach ausführbar,
- keine Löschung vorhandener Nutzdaten,
- keine automatische Umbenennung bestehender Tabellen,
- keine Löschung vorhandener DataForms,
- keine Löschung vorhandener Relationen,
- Normalisierung ungültiger Standardwerte,
- abschließende Statusabfrage.

## Ausführung in phpMyAdmin

1. Ziel-Datenbank auswählen.
2. Vorher vollständige Sicherung erstellen.
3. Registerkarte `Importieren` öffnen.
4. `migration_phase_12_complete.sql` auswählen.
5. Zeichensatz UTF-8 verwenden.
6. Import starten.
7. Abschlussabfrage kontrollieren.

## Ausführung über MariaDB/MySQL

```bash
mysql -u root -p easy_didak < migration_phase_12_complete.sql
```

Bei leerem XAMPP-Root-Passwort unter Windows:

```bat
C:\xampp\mysql\bin\mysql.exe -u root easy_didak < migration_phase_12_complete.sql
```

## Kontrolle

Nach der Migration:

```sql
SELECT *
FROM view_dataform_phase12_status
ORDER BY name;
```

Zusätzlich:

```sql
SHOW COLUMNS FROM dataform_forms;
SHOW COLUMNS FROM dataform_fields;
SHOW COLUMNS FROM dataform_relations;
```

## Wiederholbarkeit

Das Skript verwendet:

```sql
CREATE TABLE IF NOT EXISTS
ADD COLUMN IF NOT EXISTS
CREATE OR REPLACE VIEW
```

Dadurch kann es erneut ausgeführt werden, ohne vorhandene Spalten oder Tabellen doppelt anzulegen.

## Einschränkung

Das Skript führt keine fachliche Migration abweichender Altspalten durch. Falls eine ältere Installation dieselbe Information unter anderen Spaltennamen gespeichert hat, bleibt dafür eine gesonderte Datenübernahme erforderlich.

## Einordnung

Mit dieser Datei ist Punkt 2 der Phase-12-Abschlussliste umgesetzt:

```text
Konsolidiertes Phase-12-Migrationsskript
```

Der nächste Schritt ist Punkt 3:

```text
zentraler Schema- und Migrationsmanager
```
