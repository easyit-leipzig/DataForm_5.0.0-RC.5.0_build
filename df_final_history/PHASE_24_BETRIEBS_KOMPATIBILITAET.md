# Phase 24 – Betriebs- und Kompatibilitätsabsicherung

## Ziel

Phase 24 ergänzt DataForm um eine belastbare Laufzeitdiagnose für XAMPP, Apache, PHP-CLI und produktive Webserver. Dadurch werden Unterschiede zwischen Browser- und Kommandozeilen-PHP sichtbar und Betriebsfehler vor Installation, Migration oder Release erkannt.

## Neu

- öffentlicher, informationsarmer Health-Endpunkt `/health`,
- Laufzeitprofil im Diagnosecenter,
- Erkennung von Webserver, HTTPS und – soweit möglich – `mod_rewrite`,
- Anzeige der PHP-Architektur und des Sessionpfads,
- Prüfung der Schreibbarkeit des Sessionpfads,
- automatisierter Laufzeit-Kompatibilitätstest,
- XAMPP-Skripte für Batch und PowerShell.

## Datenschutz und Sicherheit

Der öffentliche Health-Endpunkt gibt keine Datenbanknamen, Dateipfade, Benutzerdaten oder Fehlermeldungen aus. Ausführliche Pfad- und PHP-Informationen bleiben ausschließlich im geschützten Admin-Diagnosecenter sichtbar.

## Abnahme

1. `/health` ohne Anmeldung aufrufen.
2. `/admin/system-check` als Administrator öffnen.
3. geladene `php.ini` im Browser mit `php --ini` in der Konsole vergleichen.
4. `tests\\runtime_compatibility\\run.bat` ausführen.
5. Apache-Rewrite, HTTPS und Sessionpfad prüfen.
