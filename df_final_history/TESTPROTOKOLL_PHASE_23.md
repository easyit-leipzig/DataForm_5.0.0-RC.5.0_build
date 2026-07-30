# Testprotokoll Phase 23

## Automatisch geprüft

- PHP-Syntax aller Projektdateien,
- Registrierung des Diagnosecenters,
- Erkennung erforderlicher und optionaler Erweiterungen,
- Ausgabe des geladenen php.ini-Pfads,
- Funktionssperre für unsicheren Paketimport,
- Staging-Build ohne ext-zip,
- Windows-Fallback in Batch und PowerShell,
- Releaseausschlüsse `.env`, `.git`, Logs und Stagingdaten,
- Versionsstand Phase 23.

## In XAMPP zu prüfen

1. `/admin/system-check` als Administrator öffnen.
2. Den angezeigten php.ini-Pfad mit `phpinfo()` vergleichen.
3. ext-zip deaktivieren und Apache neu starten.
4. Prüfen, dass ext-zip im Diagnosecenter als Fehler erscheint.
5. `build_release.bat` ausführen.
6. Prüfen, dass im Ordner `dist` trotzdem ein ZIP und `SHA256SUMS.txt` entstehen.
7. ext-fileinfo testweise deaktivieren.
8. Prüfen, dass der Paketimport sichtbar gesperrt wird.
9. Erweiterungen wieder aktivieren und Apache neu starten.
