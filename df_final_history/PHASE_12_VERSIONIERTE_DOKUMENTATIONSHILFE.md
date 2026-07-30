# Phase 12 – Versionierte Dokumentationshilfe

## Ziel

Der mitscrollende Hilferahmen zeigt nicht nur Dokumentationsinhalte, sondern auch deren technischen Stand. Änderungen an den zugrunde liegenden Markdown-Dateien werden anhand einer Prüfsumme erkannt.

## Umsetzung

### Dokumentationsmetadaten

Der Dienst `app/Services/DocumentationHelp.php` liefert für jede Quelle zusätzlich:

- eine aus dem Änderungszeitpunkt gebildete Version,
- den letzten Änderungszeitpunkt,
- eine gekürzte SHA-256-Prüfsumme,
- einen Aktualitätsstatus.

### Statusanzeige

Jedes Hilfethema besitzt eine Statusmarke:

- `aktuell`: Quelle höchstens 180 Tage alt,
- `prüfen`: Quelle zwischen 181 und 365 Tagen alt,
- `veraltet`: Quelle älter als 365 Tage,
- `Quelle fehlt`: Dokumentationsdatei nicht verfügbar.

### Änderungserkennung

Die Schaltfläche **Als gelesen markieren** speichert die aktuellen Prüfsummen im lokalen Browser-Speicher. Ändert sich später eine Dokumentationsquelle, erscheint am betreffenden Hilfethema der Hinweis **seit letztem Lesen geändert**.

Die Speicherung erfolgt nur im Browser. Es ist keine Datenbankmigration erforderlich.

## Geänderte Dateien

- `app/Services/DocumentationHelp.php`
- `app/Views/admin/partials/context-help.php`

## Prüfung

- PHP-Syntaxprüfung aller PHP-Dateien
- JavaScript-Syntaxprüfung des eingebetteten Hilferahmens
- ZIP-Integritätsprüfung
