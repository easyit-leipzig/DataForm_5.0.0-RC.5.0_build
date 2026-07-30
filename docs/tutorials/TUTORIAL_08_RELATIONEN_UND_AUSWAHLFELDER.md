# easyDidak – Phase 8: Relationen und Auswahlfelder

## 1. Ziel

Phase 8 verbindet DataForms mit anderen Datenbanktabellen. Statt einer numerischen Fremd-ID kann der Anwender einen verständlichen Eintrag aus einer Auswahlliste wählen.

Beispiel:

```text
courses.teacher_id = 7
```

wird im Formular nicht als freie Zahl, sondern als Auswahl dargestellt:

```text
Lehrkraft: [ Frau Beispiel ▼ ]
```

## 2. Neue Widget-Typen

```text
select
multiselect
```

### `select`

Speichert genau einen Wert in der Zielspalte. Typischer Anwendungsfall:

```text
teacher_id
subject_id
category_id
```

### `multiselect`

Speichert mehrere ausgewählte Werte als JSON-Array. Die Zielspalte sollte `TEXT`, `LONGTEXT` oder `JSON` sein.

Beispiel:

```json
["2","5","9"]
```

Dies ist ausdrücklich noch keine echte n:m-Beziehung. Eine n:m-Zwischentabelle wird in einer späteren Phase separat umgesetzt.

## 3. Relationskonfiguration

Für ein Select-Feld werden im DataForm-Designer festgelegt:

- Relationstabelle
- Wertspalte
- Anzeigespalte
- Text der leeren Auswahl

Beispiel:

```text
Relationstabelle: subjects
Wertspalte: id
Anzeigespalte: name
Leere Auswahl: Bitte Fach auswählen
```

## 4. Neue Metadatenfelder

`dataform_fields` wird automatisch ergänzt um:

```text
relation_table
relation_value_column
relation_label_column
empty_option_label
```

Die Migration erfolgt beim Aufruf des DataForm-Moduls nur dann, wenn die jeweilige Spalte noch fehlt.

## 5. Neue Komponente

```text
app/Modules/DataForm/RelationManager.php
```

Aufgaben:

- erlaubte Relationstabellen bereitstellen,
- Spalten einer Relationstabelle lesen,
- Select-Optionen laden,
- übermittelte Werte gegen die Datenquelle prüfen,
- gespeicherte IDs in verständliche Anzeigewerte übersetzen.

## 6. Sicherheitsprinzip

Ein übermittelter Relationswert wird nur akzeptiert, wenn er tatsächlich in der konfigurierten Relationstabelle vorkommt.

Tabellen- und Spaltennamen werden validiert. Datenwerte werden nicht direkt in SQL eingesetzt.

## 7. Formularanzeige

Die Optionen werden alphabetisch nach der Anzeigespalte sortiert. Pro Auswahlfeld werden höchstens 1.000 Datensätze geladen.

Für größere Datenquellen ist später ein AJAX-Suchfeld vorgesehen.

## 8. Listenansicht

In der Datensatzliste werden Relationswerte übersetzt.

Statt:

```text
teacher_id = 7
```

erscheint beispielsweise:

```text
Frau Beispiel
```

Mehrfachwerte werden kommasepariert angezeigt.

## 9. Einrichten einer einfachen Relation

1. DataForm öffnen.
2. Feld, beispielsweise `subject_id`, konfigurieren.
3. Widget `Auswahlliste (Relation)` wählen.
4. Relationstabelle `subjects` eintragen.
5. Wertspalte `id` eintragen.
6. Anzeigespalte `name` eintragen.
7. Konfiguration speichern.
8. Vorschau öffnen.
9. Auswahl testen.
10. Datensatz speichern und Datenbankwert kontrollieren.

## 10. Einrichten einer Mehrfachauswahl

1. Geeignete `TEXT`- oder `JSON`-Spalte anlegen.
2. Widget `Mehrfachauswahl (JSON)` wählen.
3. Relationstabelle und Spalten konfigurieren.
4. Mehrere Einträge mit Strg bzw. Cmd auswählen.
5. Speichern.
6. Den JSON-Wert in der Datenbank prüfen.

## 11. Installation

1. Bestehenden Projektordner sichern.
2. Ordner `easy_didak` aus der Phase-8-ZIP übernehmen.
3. Bestehende `.env` beibehalten.
4. Apache neu starten.
5. DataForm-Designer öffnen.

## 12. Testprotokoll

- Select ohne Relation konfigurieren: Es darf keine freie ID-Auswahl entstehen.
- gültigen Relationswert speichern,
- manipulierten Wert per Browserwerkzeug absenden: Speicherung muss abgelehnt werden,
- Datensatz bearbeiten und Vorauswahl prüfen,
- Relationsbezeichnung in der Datensatzliste prüfen,
- Mehrfachauswahl speichern und JSON kontrollieren.

## 13. Grenzen

Noch nicht enthalten:

- echte n:m-Zwischentabellen,
- abhängige Select-Felder,
- AJAX-Autocomplete für sehr große Tabellen,
- zusammengesetzte Anzeigefelder,
- automatische Relationserkennung anhand von Feldnamen,
- Foreign-Key-Verwaltung.
