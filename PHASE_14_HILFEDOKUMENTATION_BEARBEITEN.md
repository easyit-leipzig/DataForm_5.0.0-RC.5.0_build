# Phase 14 – Hilfedokumentation direkt bearbeiten

## Ziel

Die in Phase 13 katalogisierten Markdown-Dokumentationen können nun direkt im geschützten Adminbereich bearbeitet werden. Die Quelldateien bleiben weiterhin die zentrale Grundlage des mitscrollenden Hilfeframes.

## Editor

Die Detail- und Registeransicht enthalten eine Aktion **Bearbeiten**. Der Editor zeigt links den Markdown-Quelltext und rechts eine sichere Textvorschau. Die Zeichenzahl wird während der Eingabe aktualisiert.

## Validierung

Leere Dateien, Dokumente ohne Markdown-Überschrift und Inhalte über 2 MB werden abgewiesen. Es können ausschließlich bereits freigegebene `TUTORIAL_*.md`, `PHASE_*.md` und Dateien aus `docs/*.md` verändert werden.

## Sicherung und Konfliktschutz

Vor jeder Änderung wird unter `storage/help-doc-history` eine datierte Sicherungskopie erzeugt. Die beim Öffnen ermittelte SHA-256-Prüfsumme verhindert, dass zwischenzeitlich geänderte Dateien unbemerkt überschrieben werden. Das Schreiben erfolgt über eine temporäre Datei und anschließendes atomisches Umbenennen.

## Änderungsprotokoll

Jede erfolgreiche Änderung wird in `storage/help-doc-history/changes.jsonl` mit Zeitpunkt, Quelldatei, Sicherungsname, alter und neuer Prüfsumme sowie Dateigröße protokolliert. Die letzten Änderungen erscheinen im Dokumentationsregister.

## Sicherheit

Schreibvorgänge sind mit dem vorhandenen CSRF-Schutz abgesichert. Pfadwechsel und nicht freigegebene Dateitypen bleiben gesperrt. Die Vorschau führt weder Markdown-HTML noch Skripte aus.
