# Phase 13 – Zentrale Hilfedokumentationsverwaltung

## Ziel

Die in easyDidak eingebundenen Tutorial-, Phasen- und technischen Markdown-Dateien werden in einem zentralen Adminregister zusammengeführt. Dadurch lässt sich nachvollziehen, welche Quellen für die kontextbezogene Hilfe verfügbar sind und welchen Aktualitätsstatus sie besitzen.

## Neue Adminseiten

- `/admin/help-docs`: Register mit Volltextsuche, Statusfilter, Kennzahlen und Dateiliste
- `/admin/help-docs/show?file=...`: Detailansicht einer zulässigen Markdown-Quelldatei

## Funktionen

- automatische Erkennung von `TUTORIAL_*.md`, `PHASE_*.md` und `docs/*.md`
- Volltextsuche über Dateiname, Titel und Dokumentinhalt
- Filter nach `aktuell`, `prüfen`, `veraltet` und `Quelle fehlt`
- Anzeige von Version, Änderungszeit, Prüfsumme, Dateigröße und Überschriftenanzahl
- sichere, ausschließlich lesende Detailansicht
- Pfadprüfung gegen Traversal und Beschränkung auf freigegebene Dokumentationsbereiche
- eigener mitscrollender Hilfeframe auf beiden Verwaltungsseiten

## Geänderte Dateien

- `index.php`
- `app/Controllers/AdminController.php`
- `app/Controllers/HelpDocumentationController.php`
- `app/Services/DocumentationHelp.php`
- `app/Views/admin/help-docs/index.php`
- `app/Views/admin/help-docs/show.php`
- `assets/css/app.css`
