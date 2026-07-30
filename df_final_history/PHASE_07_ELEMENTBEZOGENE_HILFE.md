# Phase 7 – Elementbezogene Hilfe im Adminbereich

## Ziel

Der bereits sichtbare und mitscrollende Hilferahmen wird unmittelbar mit den Bedienelementen der jeweiligen Adminseite verbunden. Nutzer müssen nicht mehr selbst im Hilferahmen nach dem passenden Thema suchen.

## Umsetzung

Auf allen Adminseiten mit dem zentralen Hilferahmen werden automatisch kleine, runde Hilfe-Schaltflächen eingeblendet bei:

- Seiten- und Abschnittsüberschriften,
- Formularbeschriftungen,
- Tabellenüberschriften,
- Aktionsschaltflächen,
- Tabellenaktionen,
- Speichern- und Absendeaktionen.

Ein Klick auf `?` führt folgende Schritte aus:

1. Der Hilferahmen wird geöffnet, falls er eingeklappt war.
2. Der passendste Dokumentationsabschnitt wird anhand der Bezeichnung des Elements ausgewählt.
3. Nur das zugeordnete Hilfethema wird angezeigt.
4. Das auslösende Element wird kurz hervorgehoben.
5. Auf kleinen Bildschirmen wird der Hilferahmen in den sichtbaren Bereich gescrollt.

## Technische Eigenschaften

- zentrale Umsetzung in `app/Views/admin/partials/context-help.php`,
- keine Einzelpflege in jeder Admin-View erforderlich,
- vorhandene dokumentationsbasierte Hilfetexte bleiben unverändert,
- Tastaturbedienung und ARIA-Beschriftungen,
- keine Hilfe-Schaltflächen im Drucklayout,
- vorhandene Themenauswahl und Ein-/Ausklappfunktion bleiben erhalten.

## Prüfung

- PHP-Syntaxprüfung aller PHP-Dateien,
- ZIP-Integritätsprüfung,
- Prüfung der zentralen Hilfeeinbindung in allen Admin-Views.
