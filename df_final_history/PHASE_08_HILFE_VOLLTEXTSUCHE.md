# Phase 8 – Volltextsuche im Hilfeframe

## Ziel

Der zentrale, mitscrollende Hilfeframe wird um eine direkte Suche in den der jeweiligen Adminseite zugeordneten Dokumentationsabschnitten erweitert.

## Umsetzung

- Suchfeld direkt unterhalb der Überschrift „Hilfe zu dieser Seite“
- Suche ab zwei Zeichen
- Suche in Überschrift und Hilfetext aller auf der Seite verfügbaren Themen
- Ausblendung nicht passender Themen
- farbliche Markierung aller Fundstellen
- Hervorhebung des aktuell ausgewählten Treffers
- Navigation zum vorherigen und nächsten Treffer
- Trefferanzeige im Format „x von y Treffern“
- Enter wechselt zum nächsten Treffer
- Umschalt+Enter wechselt zum vorherigen Treffer
- Escape beendet die Suche und zeigt wieder alle Hilfethemen
- Auswahl eines Hilfethemas oder eines elementbezogenen Fragezeichens beendet eine bestehende Suche kontrolliert
- die Suche öffnet einen zuvor eingeklappten Hilfeframe automatisch

## Technische Änderung

Die Funktion wurde zentral in folgender Datei ergänzt:

```text
app/Views/admin/partials/context-help.php
```

Dadurch steht sie automatisch auf allen Adminseiten zur Verfügung, die den gemeinsamen Hilfeframe verwenden.

Die Stylesheet-Version der Adminseiten wurde auf `v=9` erhöht, damit Browser keine ältere CSS-Fassung aus dem Cache verwenden.

## Bedienung

1. Eine Adminseite öffnen.
2. Im rechten Hilfeframe einen Suchbegriff mit mindestens zwei Zeichen eingeben.
3. Mit den Pfeilschaltflächen oder Enter durch die Treffer wechseln.
4. Mit Escape zur vollständigen Themenansicht zurückkehren.
