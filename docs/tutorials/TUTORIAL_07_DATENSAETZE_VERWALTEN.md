# easyDidak – Phase 7: Datensätze verwalten

## 1. Ziel

Phase 6 konnte Datensätze über eine generierte DataForm neu anlegen. Phase 7 ergänzt die vollständige grundlegende CRUD-Verwaltung:

```text
Create  – Datensatz anlegen
Read    – Datensätze anzeigen
Update  – Datensatz bearbeiten
Delete  – Datensatz löschen
```

## 2. Neue Funktionen

- Datensätze einer DataForm tabellarisch anzeigen
- 20 Datensätze je Seite
- Seitennavigation
- Suche über sichtbare Text- und Zahlenfelder
- Datensatz anhand des realen Primärschlüssels laden
- vorhandene Werte im generierten Formular bearbeiten
- Datensatz nach expliziter Bestätigung löschen
- Rückmeldungen über Erfolg und Fehler

## 3. Kein fest angenommener Primärschlüssel

Die Datensatzverwaltung setzt nicht voraus, dass der Primärschlüssel `id` heißt.

`SchemaReader::primaryKey()` liest ihn aus:

```text
information_schema.COLUMNS
```

Voraussetzung ist genau ein Primärschlüsselfeld. Zusammengesetzte Primärschlüssel werden in dieser Phase bewusst noch nicht unterstützt.

## 4. Erweiterter RecordManager

Der `RecordManager` enthält jetzt:

```php
insert()
paginate()
find()
update()
delete()
```

Alle Werte werden mit PDO-Parametern gebunden. Tabellen- und Feldnamen stammen ausschließlich aus validierten Schemaangaben.

## 5. Aufruf

```text
http://localhost/easy_didak/admin/forms
```

Bei jeder DataForm stehen jetzt zur Verfügung:

```text
Konfigurieren
Neu erfassen
Datensätze
```

## 6. Listenansicht

Die Datensatzansicht zeigt:

- konfigurierte sichtbare Felder
- Primärschlüssel
- ungefähte Kurzansicht langer Inhalte
- Bearbeiten-Aktion
- geschützte Löschen-Aktion

Direkter Aufruf:

```text
http://localhost/easy_didak/admin/forms/records?id=FORMULAR_ID
```

## 7. Suche

Der Suchbegriff wird über die sichtbaren, nicht versteckten Felder angewendet. SQL-Werte werden als Parameter gebunden.

Die Suche verändert keine Daten und kann jederzeit zurückgesetzt werden.

## 8. Bearbeiten

Beim Bearbeiten werden die vorhandenen Daten in dieselben Widget-Typen eingesetzt, die bereits im DataForm-Designer festgelegt wurden.

Unterstützt sind weiterhin:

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

Schreibgeschützte Felder werden nicht in die SQL-Änderung aufgenommen.

## 9. Löschen

Löschen erfolgt ausschließlich per POST-Anfrage und verlangt:

- gültiges CSRF-Token
- DataForm-ID
- Datensatz-ID
- exakte Wiederholung der Datensatz-ID als Bestätigung

Erst danach wird ein parametrisiertes `DELETE` ausgeführt.

## 10. Installation

1. Bestehenden Projektordner sichern.
2. Ordner `easy_didak` aus der Phase-7-ZIP übernehmen.
3. Vorhandene `.env` beibehalten.
4. Apache neu starten.
5. DataForms öffnen und `Datensätze` wählen.

## 11. Testprotokoll

1. DataForm mit mehreren Datensätzen öffnen.
2. Suche testen.
3. Datensatz bearbeiten.
4. Änderung in phpMyAdmin kontrollieren.
5. Löschdialog öffnen.
6. Eine falsche Bestätigung eingeben: Löschen muss abgelehnt werden.
7. Richtige Datensatz-ID eingeben: Datensatz muss gelöscht werden.
8. Seitennavigation mit mehr als 20 Datensätzen prüfen.

## 12. Grenzen

Noch nicht enthalten:

- zusammengesetzte Primärschlüssel
- Sortierung durch Klick auf Tabellenköpfe
- frei wählbare Seitengröße
- Mehrfachauswahl und Massenaktionen
- Beziehungen und Select-Datenquellen
- Datei- und Bildupload
- Benutzerrollen je Formular
- Änderungsprotokoll

Diese Funktionen folgen in weiteren Phasen.
