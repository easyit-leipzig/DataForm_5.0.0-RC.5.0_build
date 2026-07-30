# easyDidak – Phase 6: DataForm-Designer

## 1. Ziel

Die bisherigen Phasen verwalten das Datenbankschema. Phase 6 beginnt den eigentlichen DataForm-Kern: Aus einer vorhandenen Tabelle wird ein konfigurierbares Eingabeformular erzeugt.

## 2. Funktionsumfang

Phase 6 ermöglicht:

- eine vorhandene Zieltabelle auswählen,
- automatisch eine DataForm aus ihren Spalten erzeugen,
- Bezeichnung und Widget-Typ je Feld festlegen,
- Sichtbarkeit, Pflichtfeld und Schreibschutz einstellen,
- Platzhalter, Hilfetext und Reihenfolge speichern,
- eine reale Formularvorschau öffnen,
- einen Datensatz über das generierte Formular speichern.

## 3. Architektur

```text
FormController
   ↓
DataForm
   ├── FormManager
   ├── RecordManager
   ├── SchemaReader
   └── TableManager
```

Neue Dateien:

```text
app/Controllers/FormController.php
app/Modules/DataForm/FormManager.php
app/Modules/DataForm/RecordManager.php
app/Views/admin/forms/index.php
app/Views/admin/forms/create.php
app/Views/admin/forms/edit.php
app/Views/admin/forms/preview.php
```

## 4. Metadatentabellen

Beim ersten Aufruf erzeugt das Modul automatisch:

```text
dataform_forms
dataform_fields
```

`dataform_forms` speichert Formularname, Zieltabelle, Beschreibung und Status.

`dataform_fields` speichert die Darstellung jeder realen Tabellenspalte.

## 5. DataForm anlegen

Aufruf:

```text
http://localhost/easy_didak/admin/forms
```

Dann:

```text
Neue DataForm anlegen
```

Beispiel:

```text
Formularname: Fächer verwalten
Zieltabelle: subjects
```

Nach dem Speichern werden die Spalten der Tabelle aus `information_schema` gelesen. Primärschlüssel und AUTO_INCREMENT-Felder werden automatisch ausgeblendet und schreibgeschützt.

## 6. Unterstützte Widgets

```text
text
textarea
number
decimal
date
datetime-local
checkbox
email
url
hidden
```

Die Vorauswahl wird aus dem SQL-Datentyp abgeleitet.

## 7. Felder konfigurieren

Für jedes Feld können festgelegt werden:

- Bezeichnung
- Widget
- Platzhalter
- Hilfetext
- Reihenfolge
- sichtbar
- Pflichtfeld
- schreibgeschützt

## 8. Vorschau und Datenspeicherung

Die Vorschau ist kein statisches Muster. Sie erzeugt das Formular aus den gespeicherten Metadaten. Beim Absenden prüft `RecordManager`:

- Pflichtfelder,
- Ganzzahlen,
- Dezimalzahlen,
- E-Mail-Adressen,
- URLs,
- Checkboxwerte,
- vorhandene Spalten der Zieltabelle.

Tabellen- und Spaltennamen werden ausschließlich aus geprüften Schema- und Metadateneinträgen verwendet. Werte werden als PDO-Parameter gebunden.

## 9. Installation

1. Bestehenden Ordner `easy_didak` sichern.
2. Den Projektordner aus der Phase-6-ZIP übernehmen.
3. Die vorhandene `.env` mit den funktionierenden Datenbankdaten erhalten.
4. Apache neu starten.
5. Administration öffnen:

```text
http://localhost/easy_didak/admin
```

6. `DataForms verwalten` auswählen.

## 10. Test

1. Eine einfache Tabelle, beispielsweise `subjects`, muss vorhanden sein.
2. DataForm für `subjects` anlegen.
3. Feldtypen und Bezeichnungen prüfen.
4. Vorschau öffnen.
5. Datensatz speichern.
6. In phpMyAdmin prüfen, ob der Datensatz in `subjects` vorhanden ist.

## 11. Grenzen dieser Phase

Noch nicht umgesetzt:

- Listenansicht vorhandener Datensätze,
- Datensatz bearbeiten und löschen,
- Select-Felder mit Datenquelle,
- Uploads und Bilder,
- Layoutspalten und Gruppen,
- Rollen und Berechtigungen,
- Export und Import.

Diese Funktionen werden in den folgenden Phasen schrittweise ergänzt.
