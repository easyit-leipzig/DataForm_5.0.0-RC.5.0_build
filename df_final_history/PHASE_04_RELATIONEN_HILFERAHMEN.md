# Phase 4 – Mitscrollender Hilferahmen für die Relationsverwaltung

## Ziel

Die kontextbezogene Hilfe wird auf sämtliche Seiten der zentralen Relationsverwaltung übertragen. Die Hilfe erscheint nicht als Tabellenspalte, sondern als eigener rechter Seitenrahmen. Der Rahmen bleibt beim Scrollen sichtbar und besitzt bei langen Inhalten einen eigenen vertikalen Scrollbereich.

## Umgesetzte Seiten

- Übersicht der zentralen Beziehungen
- Neue Beziehung anlegen
- Beziehung bearbeiten
- Beziehungen automatisch erkennen
- Konsistenzprüfung
- grafische Beziehungsübersicht

## Verwendete Dokumentationsquellen

- `TUTORIAL_08_RELATIONEN_UND_AUSWAHLFELDER.md`
- `TUTORIAL_09_ECHTE_N_M_BEZIEHUNGEN.md`
- `TUTORIAL_10_RELATIONEN_DESIGNER.md`
- `TUTORIAL_11_RELATIONEN_BEARBEITEN_ERKENNEN_PRUEFEN.md`
- `TUTORIAL_12_DIAGRAMM_UND_ABHAENGIGE_AUSWAHLFELDER.md`

## Verhalten

Auf breiten Bildschirmen stehen Bedienbereich und Hilfe nebeneinander. Der Hilferahmen verwendet `position: sticky`, bleibt am oberen Rand sichtbar und scrollt bei umfangreichen Hilfetexten intern. Unterhalb der definierten mobilen Breite wird die Hilfe unter dem Bedienbereich dargestellt, damit Formulare und Tabellen ihre erforderliche Breite behalten.

## Geänderte Dateien

- `app/Views/admin/relations/index.php`
- `app/Views/admin/relations/create.php`
- `app/Views/admin/relations/edit.php`
- `app/Views/admin/relations/detect.php`
- `app/Views/admin/relations/audit.php`
- `app/Views/admin/relations/diagram.php`

## Prüfung

Alle PHP-Dateien des Projektes wurden mit `php -l` auf Syntaxfehler geprüft. Das vollständige ZIP wurde anschließend mit `unzip -t` auf Integrität geprüft.
