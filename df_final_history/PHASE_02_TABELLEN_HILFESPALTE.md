# Phase 2 – Kontextbezogene Hilfe in der Tabellenverwaltung

## Ziel

Die in Phase 1 begonnene dokumentationsgebundene Hilfe wird auf sämtliche Seiten der Tabellenverwaltung erweitert.

## Umgesetzte Seiten

- Tabellenübersicht
- Tabellenstruktur
- Tabelle anlegen
- Feld ergänzen
- Feld bearbeiten
- Feld löschen
- Tabelle umbenennen
- Tabelle löschen

## Funktionsweise

In Übersichts- und Strukturtabellen wird zu jedem angezeigten Datensatz eine eigene Spalte **Hilfe** ausgegeben. Formular- und Sicherheitsseiten besitzen rechts eine kontextbezogene Hilfespalte. Die Texte werden über `DocumentationHelp` aus den vorhandenen Tutorial-Dateien gelesen. Fehlt ein Abschnitt, wird ein fachlich passender Ersatztext angezeigt.

## Prüfung

Alle PHP-Dateien sind mit `php -l` zu prüfen. Die Tabellenverwaltung ist anschließend unter `/admin/tables` aufzurufen.
