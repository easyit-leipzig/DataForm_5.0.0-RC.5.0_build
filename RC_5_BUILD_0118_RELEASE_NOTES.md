# RC.5.build.0120-WORK – Release Notes

## Schwerpunkt

Härtung der Datenbank-Ergebnisverarbeitung.

## Neu

- zentrale `DatabaseResultPolicy`
- Begrenzung von Zeilen, Spalten, Feldgrößen und Gesamtgröße
- einheitliche Spaltenstruktur je Resultset
- ausschließlich skalare Werte oder `NULL`
- Schutz vor NUL-Bytes und doppelten Spaltennamen
- Integration in das WORK-Abschluss-Gate

## Status

- Version: `5.0.0-RC.5.build.0120`
- Status: `WORK-BUILD`
- Repository-Freigabe: Nein

## Build 0120

- Zentrale DatabasePaginationPolicy ergänzt.
- Seitengröße und Offset werden begrenzt.
- Stabile, injektionsarme ORDER-BY-Ausdrücke werden validiert.
- Integration in das WORK-Abschluss-Gate.
