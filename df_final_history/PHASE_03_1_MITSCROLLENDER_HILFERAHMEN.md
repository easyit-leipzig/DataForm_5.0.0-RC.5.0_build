# Phase 3.1 – Mitscrollender Hilferahmen

## Korrektur

Die bisherige Hilfe in Tabellen- oder Zeilenspalten wurde entfernt. Sie verringerte die nutzbare Breite der Verwaltungslisten und führte insbesondere bei der Tabellenverwaltung zu stark umbrochenen Inhalten.

## Neue Darstellung

- Die Verwaltungsseite bleibt links in voller nutzbarer Breite.
- Rechts befindet sich ein eigener Hilferahmen.
- Der Hilferahmen verwendet `position: sticky` und bleibt beim vertikalen Scrollen sichtbar.
- Ist der Hilfeinhalt höher als das Browserfenster, scrollt der Rahmen intern.
- Auf schmalen Bildschirmen wird die Hilfe unterhalb des Inhalts angeordnet.
- Die Hilfespalten wurden aus Tabellen- und DataForm-Übersichten entfernt.

## Betroffene Bereiche

- Admin-Startseite
- Tabellenübersicht
- Tabellenstruktur
- DataForm-Übersicht
- alle bereits in Phase 2 und Phase 3 mit `page-with-help` ausgestatteten Bearbeitungsseiten
