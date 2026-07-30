# Phase 6 – Einheitlicher interaktiver Hilfeframe

## Ziel

Der sichtbare Hilferahmen wird für sämtliche Adminseiten zentral vereinheitlicht. Lange Hilfetexte müssen nicht mehr vollständig gleichzeitig angezeigt werden.

## Umsetzung

- zentraler Partial `app/Views/admin/partials/context-help.php`
- fest sichtbarer rechter Rahmen auf Desktop-Geräten
- Hilfethemen als auswählbare Register
- Gesamtansicht „Alle“
- Ein- und Ausklappen des Rahmens
- Speicherung des eingeklappten Zustands im Browser
- internes Scrollen langer Hilfetexte
- mobile Darstellung unterhalb des Arbeitsbereichs
- kritisches CSS direkt am Partial, daher unabhängig vom Browsercache
- Stylesheet-Version auf `v=7` angehoben
- Admin-Dashboard verwendet nun ebenfalls den zentralen Partial

## Prüfung

Nach dem Entpacken den bisherigen Projektordner vollständig ersetzen und im Browser `Strg + F5` ausführen. Auf jeder Adminseite muss rechts der Rahmen „Hilfe zu dieser Seite“ sichtbar sein. Über die Themen-Schaltflächen kann zwischen den Dokumentationsabschnitten gewechselt werden.
