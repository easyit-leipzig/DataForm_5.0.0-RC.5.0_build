# RC.5.0 – verbindliche Checkliste

## Verbindliche Abnahmepunkte

1. Installation in einem neuen Projektordner ohne Altdateien.
2. Import eines konsolidierten Clean-Dumps.
3. Import eines konsolidierten Demo-Dumps.
4. Migration eines vorhandenen RC.4-Stands.
5. Browserprüfung jeder registrierten GET-Route.
6. Funktionsprüfung aller schreibenden POST-Aktionen.
7. CRUD-Test für Tabellen, Felder, DataForms und Datensätze.
8. Test der Relationen einschließlich n:m-Beziehungen.
9. vollständiger Export-, Import- und Rollback-Rundlauf des Paketmanagers.
10. Prüfung des Hilfeframes auf jeder Adminseite.
11. Prüfung von Fehlerseiten, Logging und deaktiviertem Debugmodus.
12. Dokumentation aller bekannten Einschränkungen.

## Freigaberegel

Die Kennung `4.0.0-RC.5.0` darf erst gesetzt werden, wenn alle kritischen Punkte bestanden sind. Nichtkritische Einschränkungen müssen in `KNOWN_ISSUES.md` dokumentiert sein.

## Phase 21 – RC-Gesamtabnahme

- [x] 65 Routen statisch inventarisiert
- [x] Routendubletten ausgeschlossen
- [x] POST-/CSRF-Inventar geprüft
- [x] CRUD-, Relations- und Paketrouten geprüft
- [x] Fehlerseiten 403, 404 und 500 vorhanden
- [x] zentrale Sicherheitsheader integriert
- [x] `KNOWN_ISSUES.md` erstellt
- [x] Phase-18- und Phase-20-Regressionsprüfungen bestanden
- [ ] Browserprüfung aller Routen unter XAMPP durchgeführt
- [ ] MariaDB-Abnahmelauf Phase 19 durchgeführt
- [ ] Export–Import–Rollback-Rundlauf in realer Datenbank bestätigt
- [ ] Hilfeframe visuell in Zielbrowsern bestätigt


## Phase 22 – Build und Veröffentlichung

- [x] reproduzierbarer Buildprozess angelegt
- [x] Ausschlussregeln für Geheimnisse und Laufzeitdaten definiert
- [x] `CHANGELOG.md`, `SECURITY.md`, `UPGRADE.md` und `SUPPORT_MATRIX.md` erstellt
- [x] Release-Manifest und SHA-256-Prüfsummen vorgesehen
- [x] finale Freigabecheckliste erstellt
- [ ] Zielumgebungsabnahme vollständig abgezeichnet
- [ ] Kennung `4.0.0-RC.5.0` gesetzt
