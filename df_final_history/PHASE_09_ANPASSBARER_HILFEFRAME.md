# Phase 9 – Anpassbarer Hilfeframe

## Ziel

Der mitscrollende Hilfeframe kann an unterschiedliche Bildschirmgrößen, Tabellenbreiten und Lesebedürfnisse angepasst werden.

## Umsetzung

- Ziehbarer linker Rand des Hilfeframes auf Desktop-Bildschirmen
- Einstellbare Breite zwischen 300 und 640 Pixeln
- Automatische Anpassung des freien Arbeitsbereichs
- Schaltflächen `A−`, `A` und `A+` für die Textgröße
- Schaltfläche `↔` zum Wiederherstellen der Standardbreite
- Speicherung von Breite und Textgröße im Browser
- Beibehaltung der Einstellungen beim Seitenwechsel
- Unveränderte mobile Darstellung unterhalb des Arbeitsbereichs
- Kompatibilität mit Themenauswahl, elementbezogener Hilfe und Volltextsuche

## Bedienung

Am linken Rand des Hilfeframes ziehen, um seine Breite zu ändern. Die Schaltflächen im Bereich **Darstellung** steuern die Schriftgröße und setzen die Rahmenbreite zurück.

## Technische Dateien

- `app/Views/admin/partials/context-help.php`
- alle Adminviews: Stylesheet-Version `v=10`
