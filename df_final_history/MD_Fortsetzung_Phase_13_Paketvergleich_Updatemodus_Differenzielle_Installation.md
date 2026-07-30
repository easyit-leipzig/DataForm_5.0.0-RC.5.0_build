# easyDidak -- RC.4.27.x Entwicklungsplan

# Phase 13 -- Paketvergleich, Update-Modus und differenzielle Paketinstallation

## Ausgangsbasis

-   Abschluss: RC.4.26.0
-   Manifest 2.0
-   Zentraler Paketimport vorhanden
-   Datensatzgenauer Rollback vorhanden

------------------------------------------------------------------------

## Gesamtziel

Phase 13 erweitert den Paketmanager um echte Update-Pakete. Statt
vollständiger Neuinstallationen werden ausschließlich geänderte
Bestandteile übernommen.

------------------------------------------------------------------------

## Phase 13.1 -- Paketvergleich (Read Only)

Ziele: - Manifestvergleich - Versionsvergleich - Paket-ID-Prüfung -
SHA-256-Vergleich - Kompatibilitätsprüfung

Ergebnis: - gleich - neu - entfernt - geändert

Abschluss: - reine Analyse ohne Änderungen

------------------------------------------------------------------------

## Phase 13.2 -- Feldvergleich

Vergleich von: - DataForms - Feldern - Widgets - Validierungen -
Optionen - Reihenfolge - Relationen

Status: - ADD - REMOVE - CHANGE - KEEP

------------------------------------------------------------------------

## Phase 13.3 -- Tabellenvergleich

Vergleich: - Tabellen - Spalten - Datentypen - NULL - DEFAULT - INDEX -
UNIQUE

Erzeugung eines SQL-Diffs ohne Ausführung.

------------------------------------------------------------------------

## Phase 13.4 -- Datenvergleich

Vergleich: - Seeddaten - Lookupdaten - Abhängigkeitstabellen

Status: - neu - geändert - identisch - entfernt

------------------------------------------------------------------------

## Phase 13.5 -- Updatevorschau

Anzeige: - Feldänderungen - Tabellenänderungen - SQL-Diff -
Datenänderungen - Risiken - Rollback-Auswirkungen

------------------------------------------------------------------------

## Phase 13.6 -- Differenzielle Installation

Nur Änderungen übernehmen: - DataForms - Felder - Relationen - Seeddaten

------------------------------------------------------------------------

## Phase 13.7 -- Datenmigration

Migrationen: - Feldumbenennung - Typänderungen - Defaultwerte -
NULL-Strategien

------------------------------------------------------------------------

## Phase 13.8 -- Erweiterter Rollback

Rollback einzelner Updates: - Felder - Relationen - Daten

------------------------------------------------------------------------

## Phase 13.9 -- Versionshistorie

Neue Tabelle:

dataform_package_updates

Speichert: - alte Version - neue Version - Benutzer - Zeitpunkt - Diff -
Rollback-ID

------------------------------------------------------------------------

## Phase 13.10 -- Adminoberfläche

Neue Bereiche: - Paket vergleichen - Updatevorschau - Historie -
Update - Rollback

------------------------------------------------------------------------

## Phase 13.11 -- API

REST-Endpunkte: - compare - preview-update - install-update -
rollback-update - history

------------------------------------------------------------------------

## Phase 13.12 -- Tests

Unit-Tests: - Diff - SQL - Daten - Manifest

Integration: - Upgrade - Downgrade - Rollback - Konflikte

------------------------------------------------------------------------

## Phase 13.13 -- Dokumentation

-   Benutzerhandbuch
-   Administratorhandbuch
-   Entwicklerdokumentation
-   Testprotokoll
-   RC-Abschlussbericht

------------------------------------------------------------------------

## Bearbeitungsreihenfolge

1.  Paketvergleich
2.  Feldvergleich
3.  Tabellenvergleich
4.  Datenvergleich
5.  Updatevorschau
6.  Differenzielle Installation
7.  Datenmigration
8.  Rollback
9.  Versionshistorie
10. Adminoberfläche
11. API
12. Tests
13. Dokumentation

------------------------------------------------------------------------

## Definition of Done

-   Paketvergleich vollständig
-   differenzielle Updates implementiert
-   vollständige Vorschau
-   vollständiger Rollback
-   Updatehistorie
-   Adminintegration
-   API
-   Dokumentation
-   Tests
-   Abschluss RC.4.27.x
