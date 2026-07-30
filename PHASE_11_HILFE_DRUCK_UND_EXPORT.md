# Phase 11 – Hilfe drucken und exportieren

## Ziel

Der mitscrollende Hilferahmen kann nicht nur innerhalb der Adminoberfläche verwendet werden. Einzelne Hilfethemen oder die vollständige Seitenhilfe lassen sich jetzt ausgeben und außerhalb von easyDidak weiterverwenden.

## Umgesetzte Funktionen

- Auswahl des Ausgabeumfangs:
  - aktuelles Hilfethema
  - alle Hilfethemen der geöffneten Adminseite
- Druckansicht in einem eigenständigen, bereinigten Browserfenster
- Kopieren der Hilfe als gegliederter Klartext in die Zwischenablage
- Export als eigenständige UTF-8-HTML-Datei
- Übernahme von Überschriften, Hilfetexten und Dokumentationsquellen
- deutscher Zeitstempel in der HTML-Ausgabe
- verständliche Statusmeldungen nach Kopieren und Export
- Hinweis, wenn ein Browser das Druckfenster blockiert
- responsive Darstellung der neuen Bedienelemente

## Bedienung

1. Im Hilferahmen den Ausgabeumfang auswählen.
2. `Drucken`, `Kopieren` oder `HTML` betätigen.
3. Bei `Drucken` öffnet sich eine bereinigte Druckansicht.
4. Bei `Kopieren` liegt der Text in der Zwischenablage.
5. Bei `HTML` wird eine eigenständige Datei erzeugt.

## Technische Umsetzung

Die Erweiterung befindet sich zentral in:

```text
app/Views/admin/partials/context-help.php
```

Dadurch steht die Funktion automatisch auf allen Adminseiten zur Verfügung, die den zentralen Hilferahmen verwenden. Eine Datenbankänderung ist nicht notwendig.

## Prüfung

- PHP-Syntaxprüfung des gesamten Projekts
- JavaScript-Syntaxprüfung des Hilferahmens
- ZIP-Integritätsprüfung
