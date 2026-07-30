# easyDidak – Phase 12: Beziehungsdiagramm und abhängige Auswahlfelder

## 1. Ziel

Phase 12 ergänzt zwei Funktionen:

```text
grafische Übersicht der aktiven Beziehungen
abhängige Auswahlfelder in DataForms
```

## 2. Grafische Beziehungsübersicht

Aufruf:

```text
Administration
→ Beziehungen verwalten
→ Diagramm anzeigen
```

Direkter Pfad:

```text
/admin/relations/diagram
```

Das Diagramm zeigt:

- Haupttabellen,
- Zieltabellen,
- aktive Beziehungen,
- Beziehungstypen 1:1, 1:n und n:m,
- Bezeichnungen der Beziehungen.

Die Darstellung wird als SVG im Browser erzeugt. Es sind keine externen Bibliotheken erforderlich.

## 3. Abhängige Auswahlfelder

Ein abhängiges Auswahlfeld lädt seine Optionen erst, nachdem in einem übergeordneten Auswahlfeld ein Wert gewählt wurde.

Beispiel:

```text
Land
→ Bundesland/Region
→ Ort
```

### Beispieldaten

```text
countries
id | name

regions
id | country_id | name
```

Das Feld `region_id` soll nur Regionen des ausgewählten Landes anzeigen.

## 4. Konfiguration im DataForm-Designer

Beim untergeordneten Select werden zusätzlich gesetzt:

```text
Abhängig von Formularfeld: country_id
Filterspalte der Zieltabelle: country_id
```

Die normale Relation des untergeordneten Feldes bleibt beispielsweise:

```text
Relationstabelle: regions
Wertspalte: id
Anzeigespalte: name
```

## 5. Ablauf im Browser

1. Das untergeordnete Select ist zunächst leer und deaktiviert.
2. Der Benutzer wählt im übergeordneten Select einen Wert.
3. JavaScript ruft den JSON-Endpunkt auf.
4. Der Server prüft die Feldkonfiguration.
5. Die Optionen werden mit PDO und gebundenem Filterwert geladen.
6. Das untergeordnete Select wird aktiviert.

## 6. Neuer JSON-Endpunkt

```text
/admin/forms/relation-options
```

Parameter:

```text
field_id
parent_value
```

Beispielantwort:

```json
{
  "ok": true,
  "options": [
    {"value": "5", "label": "Bayern"},
    {"value": "8", "label": "Hessen"}
  ]
}
```

## 7. Sicherheitsprinzipien

- Die Feld-ID muss existieren.
- Das Feld muss als abhängig konfiguriert sein.
- Relationstabelle und Spalten werden gegen das Schema geprüft.
- Der Filterwert wird als PDO-Parameter gebunden.
- Tabellen- oder Spaltennamen können nicht über den Browser frei übergeben werden.
- Maximal 1.000 Optionen werden geladen.

## 8. Bearbeitung vorhandener Datensätze

Im Bearbeitungsformular wird zunächst der gespeicherte übergeordnete Wert gelesen. Danach lädt das abhängige Select seine gültigen Optionen und stellt den bisher gespeicherten Wert wieder her.

Ändert der Benutzer das übergeordnete Feld, wird die bisherige Auswahl des untergeordneten Feldes verworfen.

## 9. Installation

1. bisherigen Projektstand sichern,
2. Phase-12-Ordner übernehmen,
3. `.env` beibehalten,
4. Apache neu starten,
5. DataForm-Designer öffnen,
6. abhängiges Auswahlfeld konfigurieren.

## 10. Testprotokoll

### Diagramm

1. mehrere aktive Beziehungen anlegen,
2. Diagramm öffnen,
3. Tabellenknoten und Verbindungslinien prüfen,
4. Beziehung deaktivieren,
5. Diagramm erneut laden und prüfen.

### Abhängiges Select

1. Tabellen `countries` und `regions` vorbereiten,
2. `regions.country_id` mit Daten füllen,
3. DataForm mit `country_id` und `region_id` anlegen,
4. beide Felder als Select konfigurieren,
5. bei `region_id` Abhängigkeit und Filterspalte setzen,
6. Vorschau öffnen,
7. Land auswählen,
8. gefilterte Regionen prüfen,
9. Datensatz speichern,
10. Datensatz bearbeiten und Vorauswahl kontrollieren.

## 11. Grenzen

Noch nicht enthalten:

- frei verschiebbare Diagrammknoten,
- Zoom und Export des Diagramms,
- mehrstufige n:m-Abhängigkeiten,
- serverseitige Speicherung von Diagrammpositionen,
- abhängige Mehrfachauswahl,
- AJAX-Suchfeld für sehr große Tabellen,
- automatische Konfiguration aus Foreign Keys.
