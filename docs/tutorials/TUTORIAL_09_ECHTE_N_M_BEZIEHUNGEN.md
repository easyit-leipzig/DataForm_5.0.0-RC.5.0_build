# easyDidak – Phase 9: Echte n:m-Beziehungen

## 1. Ziel

Phase 8 unterstützte einfache Auswahlfelder und eine JSON-basierte Mehrfachauswahl. Phase 9 ergänzt echte n:m-Beziehungen über eine relationale Zwischentabelle.

Beispiel:

```text
courses
subjects
course_subject
```

Eine Lehrveranstaltung kann mehreren Fächern zugeordnet sein. Ein Fach kann wiederum in mehreren Lehrveranstaltungen vorkommen.

## 2. Datenmodell

Beispieltabellen:

```sql
CREATE TABLE courses (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    PRIMARY KEY (id)
);

CREATE TABLE subjects (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    PRIMARY KEY (id)
);

CREATE TABLE course_subject (
    course_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (course_id, subject_id)
);
```

Die Zwischentabelle speichert ausschließlich die Zuordnung:

```text
course_id | subject_id
```

## 3. Neuer Widget-Typ

```text
Mehrfachauswahl (n:m)
```

Im DataForm-Designer werden dafür konfiguriert:

- Relationstabelle
- Wertspalte
- Anzeigespalte
- Zwischentabelle
- lokale Schlüsselspalte
- Zielschlüsselspalte

Beispiel:

```text
Relationstabelle: subjects
Wertspalte: id
Anzeigespalte: name
Zwischentabelle: course_subject
Lokale Schlüsselspalte: course_id
Zielschlüsselspalte: subject_id
```

## 4. Neue Komponente

```text
app/Modules/DataForm/ManyToManyManager.php
```

Aufgaben:

- Zieloptionen aus der Relationstabelle laden,
- bestehende Zuordnungen lesen,
- übermittelte Werte validieren,
- Zuordnungen transaktional synchronisieren,
- Zuordnungen vor dem Löschen eines Hauptdatensatzes entfernen.

## 5. Synchronisierungsprinzip

Beim Speichern werden die Zuordnungen vollständig synchronisiert:

```text
1. bestehende Zuordnungen des Hauptdatensatzes löschen
2. aktuelle Auswahl validieren
3. aktuelle Zuordnungen neu einfügen
4. Transaktion abschließen
```

Dadurch entspricht die Zwischentabelle nach dem Speichern exakt der aktuellen Formularauswahl.

## 6. Unterschied zu JSON-Mehrfachauswahl

### JSON

```json
["2","5","9"]
```

liegt in einer einzelnen Spalte des Hauptdatensatzes.

### n:m

```text
course_subject
course_id | subject_id
10        | 2
10        | 5
10        | 9
```

Vorteile der echten n:m-Beziehung:

- relational auswertbar,
- sauber indexierbar,
- keine JSON-Auswertung erforderlich,
- Zielobjekte bleiben eigenständige Datensätze,
- eindeutige Zuordnungen durch zusammengesetzten Primärschlüssel möglich.

## 7. DataForm-Konfiguration

Für das n:m-Feld kann eine Hilfsspalte in der Haupttabelle verwendet werden. Diese Hilfsspalte wird beim n:m-Widget nicht beschrieben. Der Feldname dient nur als Formularschlüssel.

Beispiel:

```text
subjects_selection
```

Alternativ kann eine vorhandene, nicht anderweitig genutzte Konfigurationsspalte verwendet werden.

## 8. Datensatz anlegen

1. Hauptdaten im regulären INSERT speichern.
2. neue Primärschlüssel-ID ermitteln.
3. ausgewählte Ziel-IDs in der Zwischentabelle speichern.

## 9. Datensatz bearbeiten

Beim Öffnen des Bearbeitungsformulars liest DataForm alle vorhandenen Ziel-IDs aus der Zwischentabelle. Die zugehörigen Optionen erscheinen vorausgewählt.

## 10. Datensatz löschen

Vor dem Löschen des Hauptdatensatzes entfernt DataForm dessen Einträge aus der konfigurierten Zwischentabelle. Dies funktioniert auch in Installationen ohne Foreign Keys.

## 11. Sicherheitsprüfungen

- Tabellen und Spalten müssen existieren.
- Bezeichner werden gegen ein strenges Muster geprüft.
- Zielwerte müssen in der Relationstabelle vorkommen.
- Werte werden als PDO-Parameter gebunden.
- Synchronisierung läuft in einer Datenbanktransaktion.
- Doppelte Auswahlwerte werden entfernt.

## 12. Metadaten

`dataform_fields` erhält automatisch:

```text
junction_table
junction_local_column
junction_target_column
```

## 13. Installation

1. bisherigen Projektordner sichern,
2. Phase-9-Projekt übernehmen,
3. vorhandene `.env` erhalten,
4. Apache neu starten,
5. DataForm-Designer öffnen.

## 14. Testprotokoll

1. Haupt-, Ziel- und Zwischentabelle anlegen.
2. DataForm für die Haupttabelle erstellen.
3. Feld auf `Mehrfachauswahl (n:m)` setzen.
4. alle sechs Relationsangaben konfigurieren.
5. neuen Hauptdatensatz mit mehreren Zuordnungen speichern.
6. Zwischentabelle in phpMyAdmin prüfen.
7. Datensatz bearbeiten und Auswahl verändern.
8. prüfen, ob alte Zuordnungen entfernt wurden.
9. manipulierte Ziel-ID absenden: Speicherung muss scheitern.
10. Hauptdatensatz löschen und prüfen, ob seine Zuordnungen entfernt wurden.

## 15. Grenzen

Noch nicht enthalten:

- zusätzliche Nutzdaten in der Zwischentabelle,
- Sortierreihenfolge der Zuordnungen,
- Gültigkeitszeiträume,
- automatische Erzeugung der Zwischentabelle,
- automatische Relationserkennung,
- AJAX-Suche bei sehr großen Zieltabellen,
- Datenbank-Foreign-Keys.
