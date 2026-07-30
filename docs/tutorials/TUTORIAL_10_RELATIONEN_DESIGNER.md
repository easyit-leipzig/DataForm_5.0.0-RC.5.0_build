# easyDidak – Phase 10: Zentraler Relationen-Designer

## 1. Antwort auf die zentrale Frage

Beziehungsformulare werden ab Phase 10 hier angelegt:

```text
Administration
→ Beziehungen verwalten
→ Neue Beziehung anlegen
```

Direkter Aufruf:

```text
http://localhost/easy_didak/admin/relations
```

Die Beziehung wird zuerst zentral definiert. Anschließend wird sie einer DataForm der Haupttabelle zugeordnet.

## 2. Warum ein eigenes Modul?

Bis Phase 9 konnten Relationsdaten direkt an einzelnen DataForm-Feldern eingetragen werden. Das war technisch funktionsfähig, aber für den Benutzer unübersichtlich.

Phase 10 trennt nun:

```text
Relationen-Designer
    definiert die Beziehung einmal zentral

DataForm-Designer
    verwendet die zentrale Definition im Formular
```

## 3. Unterstützte Beziehungstypen

### 1:1

Ein Datensatz verweist auf genau einen Ziel-Datensatz.

### 1:n

Viele Datensätze der Haupttabelle können auf denselben Ziel-Datensatz verweisen. Im Formular erscheint normalerweise eine Auswahlliste.

### n:m

Mehrere Hauptdatensätze können mit mehreren Ziel-Datensätzen verbunden werden. Die Zuordnungen liegen in einer Zwischentabelle.

## 4. Neuer Menüpunkt

```text
Administration
├── Tabellenverwaltung
├── DataForm-Designer
├── Relationen-Designer
└── Abmelden
```

## 5. Neue zentrale Tabelle

```text
dataform_relations
```

Sie speichert:

```text
name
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

## 6. Beziehung anlegen

Der Assistent enthält vier Bereiche.

### Grundangaben

```text
Bezeichnung
Haupttabelle
Quellfeld
Beziehungstyp
Widget
```

### Zielangaben

```text
Zieltabelle
Wertspalte
Anzeigespalte
Leere Auswahl
```

### n:m-Angaben

```text
Zwischentabelle
Lokale Schlüsselspalte
Zielschlüsselspalte
Zwischentabelle automatisch erzeugen
```

### DataForm-Zuordnung

Eine vorhandene DataForm kann direkt ausgewählt werden. Alternativ wird die Beziehung später aus der Übersicht übertragen.

## 7. Beispiel 1:n

Ausgangslage:

```text
courses.teacher_id
teachers.id
teachers.name
```

Konfiguration:

```text
Bezeichnung: Lehrkraft
Haupttabelle: courses
Quellfeld: teacher_id
Typ: 1:n
Zieltabelle: teachers
Wertspalte: id
Anzeigespalte: name
Widget: Auswahlliste
```

Nach der Übertragung zeigt die DataForm Lehrkraftnamen an und speichert weiterhin `teacher_id`.

## 8. Beispiel n:m

Ausgangslage:

```text
courses
subjects
course_subject
```

Konfiguration:

```text
Bezeichnung: Fächer
Haupttabelle: courses
Quellfeld: subjects_selection
Typ: n:m
Zieltabelle: subjects
Wertspalte: id
Anzeigespalte: name
Zwischentabelle: course_subject
Lokale Schlüsselspalte: course_id
Zielschlüsselspalte: subject_id
```

`subjects_selection` darf bei n:m ein virtueller Feldname sein. Das DataForm-Feld wird beim Übertragen automatisch angelegt und schreibt nicht in die Haupttabelle.

## 9. Automatische Zwischentabelle

Bei n:m kann aktiviert werden:

```text
Zwischentabelle automatisch erzeugen
```

DataForm ermittelt:

- Datentyp des Primärschlüssels der Haupttabelle,
- Datentyp der Ziel-Wertspalte,
- Namen der beiden Schlüsselspalten.

Dann wird eine Tabelle mit zusammengesetztem Primärschlüssel erzeugt.

Beispiel:

```sql
CREATE TABLE course_subject (
 course_id INT UNSIGNED NOT NULL,
 subject_id INT UNSIGNED NOT NULL,
 PRIMARY KEY (course_id, subject_id)
);
```

Es werden bewusst keine Foreign Keys erzeugt, damit das Modul auch in den bisherigen schemaoffenen Installationen einsetzbar bleibt.

## 10. Beziehung auf DataForm übertragen

In der Beziehungsübersicht:

```text
DataForm auswählen
→ Übertragen
```

Bei 1:1 und 1:n muss das reale Quellfeld bereits Teil der DataForm sein.

Bei n:m darf ein virtuelles DataForm-Feld automatisch angelegt werden.

Die folgenden Feldmetadaten werden gesetzt:

```text
widget_type
relation_table
relation_value_column
relation_label_column
junction_table
junction_local_column
junction_target_column
```

## 11. Löschen einer Definition

Das Löschen entfernt nur die zentrale Definition aus `dataform_relations`.

Es löscht nicht automatisch:

- bestehende Daten,
- Zwischentabellen,
- bereits übertragene DataForm-Feldkonfigurationen.

Dadurch werden vorhandene Formulare oder Datensätze nicht unerwartet beschädigt.

## 12. Sicherheitsprüfungen

- CSRF-Schutz bei allen Schreibaktionen
- Tabellenprüfung gegen `information_schema`
- Spaltenprüfung gegen das reale Schema
- strenge Prüfung aller SQL-Bezeichner
- PDO-Parameter für Werte
- Transaktion bei Anlage und direkter Übertragung
- automatische Zwischentabelle nur mit sicheren Schlüsseltypen
- explizite ID-Bestätigung beim Löschen

## 13. Installation

1. bisherigen Projektordner sichern,
2. Ordner `easy_didak` aus der Phase-10-ZIP übernehmen,
3. vorhandene `.env` beibehalten,
4. Apache neu starten,
5. Administration öffnen,
6. `Beziehungen verwalten` auswählen.

## 14. Testprotokoll

### 1:n testen

1. Haupttabelle mit einer Schlüsselspalte vorbereiten.
2. Zieltabelle mit ID und Bezeichnung vorbereiten.
3. passende DataForm der Haupttabelle anlegen.
4. zentrale 1:n-Beziehung anlegen.
5. Beziehung auf die DataForm übertragen.
6. DataForm-Vorschau öffnen.
7. Auswahl speichern.
8. gespeicherte ID in phpMyAdmin prüfen.

### n:m testen

1. Haupt- und Zieltabelle vorbereiten.
2. n:m-Beziehung anlegen.
3. automatische Zwischentabelle aktivieren.
4. passende DataForm auswählen.
5. neuen Datensatz mit mehreren Zuordnungen speichern.
6. Zwischentabelle prüfen.
7. Datensatz bearbeiten.
8. Auswahl verändern und Synchronisierung prüfen.

## 15. Grenzen dieser Phase

Noch nicht enthalten:

- Bearbeiten einer zentralen Relation
- automatische Erkennung bereits vorhandener Beziehungen
- grafische Diagrammansicht
- abhängige Select-Felder
- AJAX-Suche für große Zieltabellen
- Zusatzfelder in n:m-Zwischentabellen
- Kaskadenregeln als konfigurierbare Oberfläche
