# easyDidak – Vollständige Paketdaten-Sicherung und datensatzgenauer Rollback

## 1. Ziel

RC.4.26.0 erweitert den zentralen Paketimport um eine datensatzgenaue Sicherung aller tatsächlich neu eingefügten Paketdaten.

Beim Rollback werden nicht mehr nur DataForm-Metadaten und neu erzeugte Tabellen berücksichtigt. Auch Datensätze, die in bereits vorhandene Tabellen eingefügt wurden, können sicher identifiziert und kontrolliert entfernt werden.

## 2. Neue Sicherungsstruktur

Der Sicherungsdatensatz besitzt jetzt:

```text
backup_version = 2.0
created_tables
previous_form
previous_fields
installed_form_name
inserted_rows
skipped_existing_rows
data_warnings
```

## 3. Datensatzstatus beim Import

Jeder Paketdatensatz wird einer Kategorie zugeordnet:

```text
inserted
existing
unzulässig
```

### inserted

Der Datensatz wurde durch diese Paketinstallation neu eingefügt. Seine sichere Identität wird gespeichert.

### existing

Der Datensatz war bereits vorhanden oder wurde wegen eines Schlüsselkonflikts mit `INSERT IGNORE` übersprungen. Er wird beim Rollback nicht verändert.

### unzulässig

Ein Datenimport in eine bereits vorhandene Tabelle ohne Primärschlüssel wird blockiert, weil eine spätere sichere Zuordnung nicht garantiert werden kann.

## 4. Gespeicherte Datensatzidentität

Für Tabellen mit Primärschlüssel wird gespeichert:

```text
Primärschlüsselspalten und -werte
SHA-256 des vollständig gespeicherten Datensatzes
```

Beispiel:

```json
{
  "key": {
    "id": 17
  },
  "row_sha256": "..."
}
```

Bei automatisch erzeugten Einzel-Primärschlüsseln wird `lastInsertId()` übernommen.

## 5. Tabellen ohne Primärschlüssel

Für bereits vorhandene Tabellen ohne Primärschlüssel werden Paketdaten nicht importiert.

Für eine durch das Paket neu erzeugte Tabelle ohne Primärschlüssel wird stattdessen eine vollständige Zeilenkopie gespeichert:

```text
row
row_sha256
```

Beim Rollback darf diese Zeile nur gelöscht werden, wenn sie anhand aller Spaltenwerte genau einmal gefunden wird.

Mehrere identische Treffer gelten als Konflikt und werden nicht automatisch gelöscht.

## 6. Schutz vor Datenverlust

Vor dem Löschen eines importierten Datensatzes wird geprüft:

```text
existiert der Datensatz noch?
stimmt seine Primärschlüsselidentität?
stimmt der SHA-256-Wert des aktuellen Datensatzes?
```

Mögliche Ergebnisse:

```text
deleted
missing
changed
```

### deleted

Der Datensatz ist unverändert und wird entfernt.

### missing

Der Datensatz wurde bereits anderweitig gelöscht. Es erfolgt keine weitere Änderung.

### changed

Der Datensatz wurde nach dem Import verändert oder ist nicht mehr eindeutig. Er wird ausdrücklich nicht gelöscht.

## 7. Erweiterte Rollback-Ergebnisse

Das Rollback-Protokoll enthält jetzt:

```text
deleted_inserted_rows
missing_inserted_rows
changed_inserted_rows
data_conflicts
dropped_tables
kept_tables
removed_form
restored_previous_form
```

## 8. Importprotokoll

Das Installationsergebnis enthält zusätzlich:

```text
inserted_row_count
skipped_row_count
data_warnings
```

Diese Werte werden nach einem zentralen Import direkt im Adminbereich angezeigt.

## 9. Ablauf des datensatzgenauen Rollbacks

```text
1. Installationsprotokoll und Schlüssel prüfen
2. installierte DataForm entfernen
3. vorherige DataForm und Felder wiederherstellen
4. alle als inserted registrierten Datensätze prüfen
5. unveränderte Paketdatensätze löschen
6. bereits fehlende Datensätze protokollieren
7. nachträglich veränderte Datensätze unangetastet lassen
8. optional neu erzeugte Tabellen löschen
9. vollständiges Rollback-Ergebnis speichern
```

## 10. Transaktionsverhalten

Die Wiederherstellung der DataForm-Metadaten und das datensatzgenaue Löschen erfolgen in einer gemeinsamen Datenbanktransaktion.

Die optionale Tabellenlöschung folgt anschließend, weil DDL-Anweisungen in MariaDB/MySQL nicht vollständig transaktional sind.

## 11. Sicherheitsentscheidung

Der Import in eine vorhandene Tabelle wird blockiert, wenn diese keinen Primärschlüssel besitzt.

Diese Einschränkung verhindert, dass später anhand unsicherer Textwerte oder nicht eindeutiger Zeilen entschieden werden müsste, welcher Datensatz entfernt werden darf.

## 12. Adminanzeige

Nach erfolgreichem Import werden jetzt angezeigt:

```text
neu erzeugte Tabellen
neu eingefügte Paketdatensätze
bereits vorhandene und übersprungene Datensätze
Datenwarnungen
Rollback-Schlüssel
```

Die Rollback-Detailansicht zeigt das vollständige JSON-Ergebnis einschließlich Datenkonflikten.

## 13. Testfälle

### Neu eingefügte Datensätze

1. Paket mit Startdaten in bestehende Tabelle importieren.
2. `inserted_row_count` prüfen.
3. Rollback ausführen.
4. Datensätze müssen entfernt sein.

### Bereits vorhandener Datensatz

1. Datensatz vor dem Import anlegen.
2. Paket importieren.
3. `skipped_row_count` muss steigen.
4. Rollback ausführen.
5. Vorhandener Datensatz muss erhalten bleiben.

### Nachträglich veränderter Paketdatensatz

1. Paket importieren.
2. einen importierten Datensatz ändern.
3. Rollback ausführen.
4. Datensatz darf nicht gelöscht werden.
5. `changed_inserted_rows` und `data_conflicts` prüfen.

### Bereits gelöschter Paketdatensatz

1. Paket importieren.
2. importierten Datensatz manuell löschen.
3. Rollback ausführen.
4. `missing_inserted_rows` muss steigen.

### Vorhandene Tabelle ohne Primärschlüssel

Erwartung:

```text
Datensätze für die vorhandene Tabelle ... können nicht sicher importiert werden,
weil kein Primärschlüssel vorhanden ist.
```

### Neue Tabelle ohne Primärschlüssel

1. Tabelle durch Paket anlegen.
2. Datensätze importieren.
3. Rollback ohne Tabellenlöschung durchführen.
4. exakt eindeutige Zeilen werden entfernt.
5. bei doppelten identischen Zeilen wird nicht automatisch gelöscht.

## 14. Versionsstand

```text
easyDidak RC.4.26.0
PackageManifest Generator RC.4.26.0
```

## 15. Einordnung

Damit ist Punkt 12 umgesetzt:

```text
vollständige Paketdaten-Sicherung und datensatzgenauer zentraler Rollback
```

Der nächste Schritt ist Punkt 13:

```text
Paketvergleich, Update-Modus und differenzielle Paketinstallation
```
