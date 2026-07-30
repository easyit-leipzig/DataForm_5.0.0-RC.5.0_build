# Phase 15 – Dokumentationsversionen vergleichen und wiederherstellen

## Ziel

Die in Phase 14 automatisch erzeugten Sicherungen werden im Adminbereich nutzbar gemacht. Administratoren können frühere Dokumentationsstände aufrufen, mit dem aktuellen Inhalt vergleichen und kontrolliert wiederherstellen.

## Versionsverlauf

Für jede freigegebene Markdown-Dokumentation steht eine eigene Verlaufseite bereit. Sie zeigt den aktuellen Stand und alle protokollierten Sicherungen mit Zeitpunkt, Prüfsummen, Dateigröße und Sicherungsnamen.

Aufruf:

```text
/admin/help-docs/history?file=...
```

## Vergleichsansicht

Die Vergleichsansicht arbeitet zeilenweise. Ergänzte Zeilen werden grün, entfernte Zeilen rot und unveränderte Zeilen neutral dargestellt. Zusätzlich werden die Mengen der ergänzten, entfernten und unveränderten Zeilen zusammengefasst.

Aufruf:

```text
/admin/help-docs/compare?file=...&backup=...
```

## Wiederherstellen

Eine Sicherung kann nur per POST-Anfrage mit gültigem CSRF-Token wiederhergestellt werden. Vor dem Zurückspielen wird der bis dahin aktuelle Stand erneut gesichert. Dadurch bleibt jede Wiederherstellung reversibel.

Zusätzlich prüft die Anwendung die aktuelle Prüfsumme. Wurde das Dokument zwischen Vergleich und Wiederherstellung verändert, wird der Vorgang abgebrochen.

## Sicherheit

- Sicherungen dürfen nur aus `storage/help-doc-history/` gelesen werden.
- Der Sicherungsname darf keine Pfadbestandteile oder Verzeichniswechsel enthalten.
- Eine Sicherung muss einem protokollierten Eintrag des ausgewählten Dokuments zugeordnet sein.
- Dokumentpfade unterliegen weiterhin der vorhandenen Freigabeliste.
- Jede Wiederherstellung wird im Änderungsprotokoll vermerkt.

## Neue Routen

```text
GET  /admin/help-docs/history
GET  /admin/help-docs/compare
POST /admin/help-docs/restore
```

## Geänderte und neue Dateien

```text
app/Services/DocumentationHelp.php
app/Controllers/HelpDocumentationController.php
app/Views/admin/help-docs/index.php
app/Views/admin/help-docs/show.php
app/Views/admin/help-docs/edit.php
app/Views/admin/help-docs/history.php
app/Views/admin/help-docs/compare.php
index.php
PHASE_15_DOKUMENTATIONSVERSIONEN_VERGLEICHEN_WIEDERHERSTELLEN.md
```
