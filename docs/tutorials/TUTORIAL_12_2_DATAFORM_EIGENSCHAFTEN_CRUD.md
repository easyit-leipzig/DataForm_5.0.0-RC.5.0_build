# easyDidak – Zwischenphase 12.2: CRUD der DataForm-Eigenschaften

## 1. Anlass

Die bisherige DataForm-Verwaltung vermischte zwei Ebenen:

```text
Eigenschaften des Formulars
Konfiguration der einzelnen Formularfelder
```

Die Zwischenphase 12.2 trennt beide Bereiche.

## 2. Neue Verwaltungsstruktur

```text
Administration
→ DataForm-Designer
```

Jede DataForm besitzt jetzt:

```text
Eigenschaften
Felder
Neu erfassen
Datensätze
```

## 3. Vollständiges CRUD der DataForms

### Create

Eine DataForm wird aus einer vorhandenen Tabelle erzeugt.

### Read

Die Übersicht zeigt:

- internen Namen,
- sichtbaren Formulartitel,
- Zieltabelle,
- Feldanzahl,
- Aktivstatus.

### Update

Unter `Eigenschaften` werden die Formular-Metadaten bearbeitet.

### Delete

Eine DataForm kann nach exakter Namensbestätigung gelöscht werden.

Dabei werden nur gelöscht:

```text
dataform_forms
dataform_fields
```

Nicht gelöscht werden:

```text
reale Zieltabelle
Datensätze der Zieltabelle
zentrale Relationen
```

## 4. Bearbeitbare Eigenschaften

```text
interner DataForm-Name
sichtbarer Formulartitel
Beschreibung
Beschriftung der Speichern-Schaltfläche
eigene Erfolgsmeldung
Datensätze pro Seite
optionale CSS-Klasse
Aktivstatus
Beschreibung anzeigen
Anlegen erlauben
Bearbeiten erlauben
Löschen erlauben
```

## 5. DataForm duplizieren

Eine DataForm kann vollständig kopiert werden.

Übernommen werden:

- allgemeine Eigenschaften,
- sämtliche Formularfelder,
- Widgettypen,
- Pflicht- und Sichtbarkeitseinstellungen,
- Relationskonfigurationen,
- n:m-Konfigurationen,
- abhängige Select-Konfigurationen.

Die Kopie wird zunächst inaktiv angelegt, damit sie kontrolliert geprüft werden kann.

## 6. Trennung von Eigenschaften und Feldern

```text
Eigenschaften
```

steuert das Formular als Ganzes.

```text
Felder
```

steuert weiterhin:

- Feldbezeichnung,
- Widgettyp,
- Platzhalter,
- Hilfetext,
- Pflichtfeld,
- Sichtbarkeit,
- Schreibschutz,
- Sortierung,
- Beziehungen,
- abhängige Auswahlfelder.

## 7. Formularanzeige

Die Vorschau berücksichtigt jetzt:

- sichtbaren Formulartitel,
- Beschreibung ein/aus,
- CSS-Klasse,
- eigene Beschriftung der Speichern-Schaltfläche,
- eigene Erfolgsmeldung,
- Aktivstatus,
- Berechtigung zum Anlegen.

## 8. Datensatzübersicht

Die Seitengröße ist je DataForm einstellbar:

```text
5 bis 200 Datensätze pro Seite
```

Die Schaltfläche für neue Datensätze wird nur angezeigt, wenn:

```text
DataForm aktiv
und
Anlegen erlaubt
```

## 9. Neue Routen

```text
GET  /admin/forms/properties
POST /admin/forms/update-properties
POST /admin/forms/duplicate
POST /admin/forms/delete
```

## 10. Neue Datenbankfelder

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

## 11. Testprotokoll

### Eigenschaften

1. DataForm öffnen.
2. `Eigenschaften` auswählen.
3. Titel, Beschreibung und Schaltflächenbezeichnung ändern.
4. speichern.
5. Vorschau kontrollieren.

### Aktivstatus

1. DataForm deaktivieren.
2. Übersicht kontrollieren.
3. Neuanlage prüfen.
4. DataForm wieder aktivieren.

### Duplizieren

1. konfigurierte DataForm öffnen.
2. Namen der Kopie eintragen.
3. duplizieren.
4. Kopie öffnen.
5. Feld- und Relationskonfiguration vergleichen.
6. Kopie aktivieren.

### Löschen

1. Test-DataForm öffnen.
2. DataForm-Namen exakt bestätigen.
3. löschen.
4. prüfen, dass die reale Tabelle und ihre Datensätze weiterhin vorhanden sind.

## 12. Einordnung

Mit Zwischenphase 12.1 besitzt easyDidak Tabellen-CRUD.

Mit Zwischenphase 12.2 besitzt easyDidak DataForm-CRUD.

Erst damit ist die administrative Grundlage vollständig genug, um Phase 13 mit Validierungsregeln und Geschäftslogik zu beginnen.
