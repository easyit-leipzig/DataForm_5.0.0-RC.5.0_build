# easyDidak – Zentraler Schema- und Migrationsmanager

## 1. Ziel

Mit RC.4.17.0 werden Schemaänderungen nicht mehr ausschließlich verteilt durch einzelne Modulklassen ausgeführt. Der neue zentrale Manager verwaltet:

- verfügbare Migrationen,
- aktuelle Datenbankversion,
- Ausführungsreihenfolge,
- SHA-256-Prüfsummen,
- Migrationsbatches,
- Laufzeit,
- Erfolg oder Fehler,
- dauerhafte Fehlerprotokolle.

## 2. Administration

```text
Administration
→ Schema- und Migrationsmanager
```

Direkte Route:

```text
/admin/migrations
```

Die Ansicht zeigt:

- aktuelle Datenbankversion,
- neueste verfügbare Migration,
- ausstehende Migrationen,
- erfolgreiche Migrationen,
- fehlgeschlagene Migrationen,
- nachträglich veränderte Migrationsdateien,
- vollständige Migrationshistorie.

## 3. Migrationshistorie

Der Manager erzeugt automatisch:

```text
dataform_migrations
```

Gespeichert werden:

```text
migration_key
migration_name
checksum
batch_no
status
execution_ms
error_message
executed_at
```

## 4. Migrationsdateien

Migrationsdateien liegen unter:

```text
database/migrations
```

und müssen dem Muster entsprechen:

```text
*.migration.php
```

Die erste zentrale Migration lautet:

```text
20260728_1200_phase12_core.migration.php
```

## 5. Definition einer Migration

Eine Migration liefert ein PHP-Array zurück:

```php
return [
    'key' => '20260728_1200_phase12_core',
    'name' => 'Phase 12 – DataForm-Kernschema',
    'description' => 'Beschreibung',
    'up' => static function (PDO $pdo, MigrationManager $migration): void {
        // Schemaänderung
    },
];
```

Der Schlüssel muss dem Schema entsprechen:

```text
JJJJMMTT_HHMM_bezeichnung
```

## 6. Ausführung über die Administration

1. vollständige Datenbanksicherung erstellen,
2. Schema- und Migrationsmanager öffnen,
3. Status kontrollieren,
4. alle ausstehenden oder eine einzelne Migration auswählen,
5. `MIGRIEREN` eingeben,
6. Ausführung starten,
7. Ergebnis und Historie prüfen.

## 7. Ausführung über die Kommandozeile

Status:

```bash
php database/migrations/migrate.php status
```

Alle ausstehenden Migrationen:

```bash
php database/migrations/migrate.php migrate
```

Eine konkrete Migration:

```bash
php database/migrations/migrate.php migrate 20260728_1200_phase12_core
```

## 8. Prüfsummen

Für jede Migrationsdatei wird eine SHA-256-Prüfsumme gespeichert.

Wurde eine bereits erfolgreich ausgeführte Datei nachträglich verändert, erscheint der Zustand:

```text
changed
```

Die automatische Ausführung wird dann abgebrochen. Dadurch wird verhindert, dass eine bereits protokollierte Migration unbemerkt einen anderen Inhalt erhält.

Eine Korrektur muss als neue Migration angelegt werden.

## 9. Statuswerte

```text
pending
success
failed
changed
skipped
```

### pending

Die Migration wurde noch nicht ausgeführt.

### success

Die Migration wurde erfolgreich registriert.

### failed

Die Migration ist fehlgeschlagen. Die Fehlermeldung wird gespeichert.

### changed

Datei und gespeicherte Prüfsumme stimmen nicht mehr überein.

### skipped

Die Migration war bereits erfolgreich ausgeführt und wurde übersprungen.

## 10. Batches

Jeder Ausführungslauf erhält eine neue Batchnummer.

Dadurch ist nachvollziehbar, welche Migrationen gemeinsam gestartet wurden.

## 11. Hilfsmethoden

Der Manager stellt bereit:

```text
tableExists()
columnExists()
addColumnIfMissing()
```

Damit können Migrationen idempotent entwickelt werden.

## 12. Transaktionen und DDL

Der Manager verwendet Transaktionen, soweit die Datenbank dies unterstützt.

MariaDB und MySQL führen bei vielen DDL-Anweisungen implizite Commits aus. Deshalb kann eine fehlgeschlagene Migration trotz Transaktionsbehandlung bereits einzelne Schemaänderungen vorgenommen haben.

Migrationen müssen daher:

- kleine, nachvollziehbare Schritte enthalten,
- vor jeder Änderung den Ist-Zustand prüfen,
- mehrfach ausführbar sein,
- keine destruktiven Änderungen ohne eigene Sicherungslogik ausführen.

## 13. Enthaltene erste Migration

Die Migration `20260728_1200_phase12_core` erzeugt oder ergänzt:

```text
dataform_forms
dataform_fields
dataform_relations
```

Sie ergänzt außerdem:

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

## 14. Neue Routen

```text
GET  /admin/migrations
POST /admin/migrations/run
```

## 15. Sicherheitsmaßnahmen

- CSRF-Prüfung,
- exakte Bestätigung mit `MIGRIEREN`,
- keine Ausführung veränderter Bestandsmigrationen,
- SQL-Bezeichnerprüfung,
- dauerhafte Fehlerprotokollierung,
- keine freie SQL-Eingabe über die Oberfläche,
- Migrationen nur aus dem festen Migrationsverzeichnis.

## 16. Test

### Status

```bash
php database/migrations/migrate.php status
```

Erwartung vor dem ersten Lauf:

```text
PENDING 20260728_1200_phase12_core
```

### Migration

```bash
php database/migrations/migrate.php migrate
```

Erwartung:

```text
SUCCESS 20260728_1200_phase12_core
```

### Wiederholung

```bash
php database/migrations/migrate.php migrate
```

Erwartung:

```text
SKIPPED 20260728_1200_phase12_core
```

### Prüfsummenänderung

Eine bereits ausgeführte Migrationsdatei darf nicht verändert werden. Wird sie testweise verändert, muss die Administrationsansicht `changed` melden und die Ausführung blockieren.

## 17. Einordnung

Damit ist Punkt 3 der Phase-12-Abschlussliste umgesetzt:

```text
zentraler Schema- und Migrationsmanager
```

Der nächste Schritt ist Punkt 4:

```text
Paketmanager vollständig machen und eigenständige Laufzeit klar abgrenzen
```
