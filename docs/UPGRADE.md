# Upgrade auf RC.5.build.0044 WORK

1. vollständiges Datei- und Datenbankbackup erstellen.
2. laufende Schreibzugriffe sperren.
3. Paket-SHA-256 prüfen.
4. bestehende Konfiguration und nutzergenerierte Dateien sichern.
5. Anwendungscode ersetzen, Konfiguration nicht überschreiben.
6. ausstehende Migrationen in aufsteigender Reihenfolge ausführen.
7. besonders die Migrationen Build 0041 und 0042 prüfen.
8. Cache und Sitzungen kontrolliert erneuern.
9. End-to-End- und Paketintegritätstest ausführen.
10. erst nach erfolgreicher Abnahme Schreibzugriffe wieder freigeben.
