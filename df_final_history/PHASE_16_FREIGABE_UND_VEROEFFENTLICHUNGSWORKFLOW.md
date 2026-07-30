# Phase 16 – Freigabe- und Veröffentlichungsworkflow

## Ziel
Hilfedokumente werden nicht mehr nur bearbeitet und versioniert, sondern durchlaufen einen nachvollziehbaren Statusprozess.

## Status
- Entwurf
- in Prüfung
- freigegeben
- veröffentlicht

## Verhalten
Nach jeder Inhaltsänderung wird das Dokument automatisch auf **Entwurf** zurückgesetzt. Der Status kann in der Leseansicht mit einem Vermerk geändert werden. Das Dokumentationsregister kann nach dem Freigabestatus gefiltert werden.

## Speicherung
Die Workflowdaten liegen ohne Datenbankänderung in `storage/help-doc-workflow.json`. Gespeichert werden Status, Zeitpunkt, Vermerk und die Prüfsumme des Dokuments.
