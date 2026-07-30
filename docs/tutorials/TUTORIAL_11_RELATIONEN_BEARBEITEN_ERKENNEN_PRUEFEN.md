# easyDidak – Phase 11: Beziehungen bearbeiten, erkennen und prüfen

## 1. Ziel

Phase 10 führte den zentralen Relationen-Designer ein. Phase 11 ergänzt drei für den dauerhaften Betrieb notwendige Funktionen:

```text
Beziehung bearbeiten
Beziehungen automatisch erkennen
Beziehungen auf Konsistenz prüfen
```

## 2. Aufruf

```text
Administration
→ Beziehungen verwalten
```

Direkt:

```text
http://localhost/easy_didak/admin/relations
```

Neue Aktionen:

```text
Neue Beziehung anlegen
Automatisch erkennen
Konsistenz prüfen
Bearbeiten
```

## 3. Beziehungen bearbeiten

Jede zentrale Beziehungsdefinition besitzt jetzt die Aktion:

```text
Bearbeiten
```

Bearbeitet werden können:

- Bezeichnung,
- Haupttabelle,
- Quellfeld,
- Beziehungstyp,
- Zieltabelle,
- Wertspalte,
- Anzeigespalte,
- Widget,
- leere Auswahl,
- Zwischentabelle,
- lokale Schlüsselspalte,
- Zielschlüsselspalte,
- Aktivstatus.

Nach einer Änderung wird die Definition erneut gegen das reale Schema validiert.

Wichtig: Bereits auf DataForms übertragene Feldkonfigurationen werden nicht stillschweigend verändert. Die aktualisierte Beziehung wird anschließend in der Übersicht erneut auf die gewünschte DataForm übertragen.

## 4. Automatische Erkennung

Aufruf:

```text
Beziehungen verwalten
→ Automatisch erkennen
```

Die Erkennung sucht nach zwei Mustern.

### Direkte Beziehungen

Felder mit dem Suffix:

```text
_id
```

Beispiel:

```text
courses.teacher_id
```

Dazu wird eine passende Tabelle gesucht, zum Beispiel:

```text
teacher
teachers
```

### n:m-Zwischentabellen

Eine Tabelle gilt als möglicher n:m-Kandidat, wenn sie unter anderem:

- zwei Primärschlüsselspalten besitzt,
- beide Spalten auf `_id` enden,
- nur wenige weitere Spalten enthält,
- zu zwei vorhandenen Tabellen passt.

Beispiel:

```text
course_subject
course_id
subject_id
```

## 5. Vorschläge statt automatischer Änderungen

Die Erkennung speichert zunächst nichts. Jeder Fund erscheint als Vorschlag mit:

- Haupttabelle und Quellfeld,
- Beziehungstyp,
- Zieltabelle,
- möglicher Zwischentabelle,
- Vertrauensstufe,
- Begründung.

Erst die Aktion:

```text
Übernehmen
```

legt eine zentrale Beziehungsdefinition an.

## 6. Ermittlung der Anzeigespalte

Für die Anzeigespalte werden bevorzugt gesucht:

```text
name
title
label
bezeichnung
lastname
username
```

Ist keine dieser Spalten vorhanden, wird die erste geeignete Textspalte verwendet. Als letzter Rückfall wird der Primärschlüssel eingesetzt.

Das Ergebnis muss deshalb nach der Übernahme im Bearbeitungsformular kontrolliert werden.

## 7. Konsistenzprüfung

Aufruf:

```text
Beziehungen verwalten
→ Konsistenz prüfen
```

Für jede Beziehung werden geprüft:

- Existenz der Haupttabelle,
- Existenz der Zieltabelle,
- Existenz des Quellfeldes bei 1:1 und 1:n,
- Existenz von Wert- und Anzeigespalte,
- Existenz der Zwischentabelle bei n:m,
- Existenz der beiden Zwischentabellenspalten,
- Anzahl passender DataForm-Feldkonfigurationen,
- Aktivstatus.

Mögliche Zustände:

```text
gültig
fehlerhaft
inaktiv
```

## 8. Typischer Arbeitsablauf

```text
1. Datenbanktabellen anlegen oder importieren
2. Relationen automatisch erkennen
3. Vorschläge kontrollieren
4. passende Vorschläge übernehmen
5. Beziehungen gegebenenfalls bearbeiten
6. Beziehungen auf DataForms übertragen
7. Konsistenzprüfung ausführen
8. DataForm-Vorschau testen
```

## 9. Sicherheitsprinzipien

- Erkennung verändert das Schema nicht.
- Vorschläge müssen einzeln bestätigt werden.
- Beim Bearbeiten erfolgt eine vollständige Schemavalidierung.
- SQL-Bezeichner werden streng geprüft.
- Datenwerte werden über PDO gebunden.
- CSRF-Schutz gilt für Update und Import.
- Inaktive Beziehungen bleiben dokumentiert, werden aber deutlich gekennzeichnet.

## 10. Installation

1. bisherigen Projektordner sichern,
2. Phase-11-Projektordner übernehmen,
3. vorhandene `.env` beibehalten,
4. Apache neu starten,
5. Administration und Relationen-Designer öffnen.

## 11. Testprotokoll

### Bearbeiten

1. vorhandene Beziehung öffnen,
2. Bezeichnung ändern,
3. speichern,
4. Übersicht kontrollieren,
5. ungültige Tabelle eintragen und Ablehnung prüfen.

### Erkennung

1. Tabelle mit `teacher_id` vorbereiten,
2. passende Tabelle `teachers` bereitstellen,
3. automatische Erkennung öffnen,
4. Vorschlag prüfen und übernehmen,
5. n:m-Zwischentabelle mit zwei Primärschlüsseln testen.

### Prüfung

1. gültige Beziehung prüfen,
2. eine referenzierte Spalte testweise umbenennen,
3. Konsistenzprüfung erneut öffnen,
4. Fehlerstatus prüfen,
5. Schema reparieren und erneut prüfen.

## 12. Grenzen

Noch nicht enthalten:

- grafisches ER-Diagramm,
- intelligente Pluralisierung für alle Sprachen,
- echte Foreign-Key-Analyse,
- automatische Übernahme mehrerer Vorschläge,
- Änderungsverlauf zentraler Beziehungen,
- Rücksynchronisierung auf alle DataForms mit einem Klick,
- abhängige Auswahlfelder.
