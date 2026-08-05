
## 5.0.0-RC.5.build.0036 – WORK

- Freigabekette als CSV exportierbar.
- SHA-256-Datei für den Abnahme-Snapshot ergänzt.
## 5.0.0-RC.5.build.0029 – WORK-BUILD
- Konfigurierbare Gesundheitsgrenzwerte, CSV-Statusbericht und quittierbare Warnungen.

# 5.0.0-RC.5.build.0027

- Synchronisationstrend als CSV exportierbar.
- Synchronisations-Ereignisse als JSON-Timeline exportierbar.
- Konsolidierte Betriebsdiagnose als JSON exportierbar.

## 5.0.0-RC.5.build.0026 – WORK-BUILD

- 24-Stunden-Synchronisationstrend ergänzt.
- Betriebsübersicht als JSON exportierbar.
- Wiederöffnungsbericht als CSV ergänzt.

## 5.0.0-RC.5.build.0024 – WORK-BUILD

- Benannte Filtervorlagen, Export-Metadaten und Wiederöffnungsstatistik.

## 5.0.0-RC.5.build.0023 – WORK-BUILD

- JSON-Diagnoseexport, sitzungsbezogene Filtervorgaben und auditierte Wiederöffnung von Fehlerfällen.

## 5.0.0-RC.5.build.0022 (WORK)
- Zeitraumfilter, Fehler-CSV, Wiederöffnung quittierter Fehlerfälle.
- Verzeichnisstatus DEV und Paketstatus RELEASE dokumentiert.

## 5.0.0-RC.5.build.0021 – 2026-07-30

- Filterbare Synchronisationshistorie nach Status, Auslöser und Quittierung.
- Separater Fehlerbericht für fehlgeschlagene Läufe.
- CSRF-geschützte Massenquittierung für bis zu 500 Fehlerläufe.
- Audit-Protokollierung der Massenquittierung.

## 5.0.0-RC.5.build.0020 – 2026-07-30
- Konfigurierbare Warnschwelle, Diagnoseexport und Fehlerquittierung.

## 5.0.0-RC.5.build.0019 – 2026-07-30

- Wartungsdiagnose für Passwortmaßnahmen-Synchronisation ergänzt.
- Verdacht auf hängengebliebene Läufe wird angezeigt.
- Alte Synchronisationsprotokolle können administrativ bereinigt werden.

## 5.0.0-RC.5.build.0018

- Sperrschutz gegen parallele Passwortmaßnahmen-Synchronisationen.
- Fehlerprotokollierung für fehlgeschlagene Läufe.
- Laufzeitmessung und Anzeige im Adminbereich.
- Status `skipped` für wegen aktiver Sperre nicht gestartete Läufe.

# DataForm 5.0.0-RC.5.build.0009

- Passwortablauf-Bericht mit Filtern nach Rolle, Sicherheitsstufe, Passwortstatus, Kontostatus und Benutzername.
- CSV-Export des gefilterten Berichts.
- Keine Datenbankmigration erforderlich.

# Changelog

## 5.0.0-RC.5.build.0003 – 2026-07-30
- Administrator-2FA-Richtlinie durchgesetzt
- Sicherheitsdashboard erweitert
- Richtlinienhistorie ergänzt

# DataForm Änderungsprotokoll

## 5.0.0-RC.5.build.0001 – 2026-07-30

- separaten RC.5.build-Entwicklungszweig begonnen
- Ausgangsstand 5.0.0-RC.5.1.7 übernommen
- Build-Metadaten, Migrationen, Tests und Build-Changelog strukturiert
- keine funktionale oder datenbankseitige Änderung

## 5.0.0-RC.5.1.2 – 2026-07-30

- Fehlversuchszähler und zeitlich begrenzte Kontosperre
- Administrator-Entsperrfunktion
- verschärfte, konfigurierbare Passwortregeln
- Datenbankmigration für neue Sicherheitsfelder


## 5.0.0-RC.5.0 – Phase 26

- geführten Zielumgebungs-Abnahmeassistenten ergänzt
- sechs reale Freigabeprüfungen mit Durchführungshinweisen und Nachweisfeldern abgebildet
- Bestätigung und Rücknahme nur durch Administratoren, mit CSRF-Schutz und Audit-Log
- Freigabenachweise enthalten Benutzer, Zeitpunkt und Bemerkung
- Release-Gate und Abnahmeassistent verwenden dieselbe revisionsfähige Nachweisdatei

## 4.0.0-RC.5.0-pre9 – Phase 25

- zentrales Release-Gate ergänzt
- automatische und manuelle Abnahmen zusammengeführt
- geschützte Seite `/admin/release-gate` ergänzt
- CLI-Freigabeprüfung und protokollierte manuelle Bestätigungen ergänzt
- finale RC-Hochstufung an eindeutige Gate-Entscheidung gebunden


## 4.0.0-RC.5.0-pre7 – Phase 23

- Systemdiagnose für PHP-Version, Erweiterungen, php.ini, Schreibrechte und Uploadgrenzen.
- Anzeige der tatsächlich geladenen php.ini.
- verständliche Funktionssperre für unsicheren Paketimport.
- PowerShell-ZIP-Fallback für Windows-Builds ohne ext-zip.
- korrigiertes Batch-Buildskript.
- Standardzeitzone Europe/Berlin.
# Änderungsprotokoll

## 4.0.0-RC.5.0-pre6 – 30.07.2026

### Hinzugefügt

- reproduzierbarer Release-Build mit Ausschlussregeln,
- Datei- und Release-Prüfsummen,
- Release-Manifest,
- Sicherheits-, Upgrade- und Supportdokumentation,
- automatisierte Build-Validierung,
- abschließendes Freigabeprotokoll für XAMPP und MariaDB.

### Konsolidiert

- Phase 18: Anmeldung, Rollen, Routenschutz, Installer-Lock und Audit-Log,
- Phase 19: Clean-, Demo-, Upgrade- und Rollback-Datenbankpfad,
- Phase 20: sichere Paketannahme und strenger Manifest-/SQL-Validator,
- Phase 21: Routen-, CSRF-, Fehler-, Logging- und Sicherheitsheaderprüfung.

### Sicherheit

- echte `.env` und `.git` werden vom Build ausgeschlossen,
- Laufzeitlogs, Cache-, Upload- und Staging-Inhalte werden nicht veröffentlicht,
- Produktionsvorlage verwendet deaktivierten Debugmodus und sichere Sessions.

### Noch offen

Die endgültige Kennung `4.0.0-RC.5.0` wird erst nach dem dokumentierten Browser- und MariaDB-Abnahmelauf gesetzt.

## 4.0.0-RC.5.0-pre8 – Phase 24

- öffentlicher minimaler Health-Endpunkt,
- erweitertes Laufzeit- und Webserverprofil,
- Diagnose von Apache, mod_rewrite, HTTPS und Sessionpfad,
- automatisierter Runtime-Kompatibilitätstest,
- neue XAMPP-Abnahmeskripte.

## 5.0.0-RC.5.1.1 – 2026-07-30
- Administratorische Benutzerverwaltung ergänzt.
- Rollen-, Aktivstatus- und Passwortpflege ergänzt.
- Schutzregeln für Administratorkonten ergänzt.

## 5.0.0-RC.5.1.5
- Optionale TOTP-Zwei-Faktor-Authentifizierung
- Einmal verwendbare Backup-Codes
- Zweite Login-Stufe und persönliche 2FA-Verwaltung


## 5.0.0-RC.5.build.0006 – 2026-07-30
- Sicherheitsstufenabhängigen Passwortablauf ergänzt.
- Passwort-Historie und Wiederverwendungsschutz ergänzt.
- Erzwungenen Passwortwechsel und persönliche Passwortänderung ergänzt.

## 5.0.0-RC.5.build.0014
- Passwortmaßnahmen werden nach erfolgreichem Passwortwechsel automatisch systemseitig abgeschlossen und historisiert.

## 5.0.0-RC.5.build.0015
- Passwortmaßnahmen werden bei erneutem Ablauf oder administrativ erzwungenem Passwortwechsel automatisch wieder geöffnet und historisiert.

## 5.0.0-RC.5.build.0016

- Zentrale Synchronisation abgelaufener Passwortmaßnahmen.
- Admin-Auslösung und CLI-Wartungsskript ergänzt.
- Systemseitige Wiedereröffnung wird historisiert und dedupliziert.

## 5.0.0-RC.5.build.0017
- Konfigurierbare automatische Passwortmaßnahmen-Synchronisation.
- Wartungsstatus und Laufprotokoll ergänzt.

## 5.0.0-RC.5.build.0025
- Betriebsübersicht, JSON-Fehlerexport und Massen-Wiederöffnung für Synchronisationsfehler ergänzt.

## 5.0.0-RC.5.build.0028
- Gesundheitsbewertung, Grenzwertwarnungen und zusammengefasste Admin-Statusseite für die Passwortmaßnahmen-Synchronisation ergänzt.


## 5.0.0-RC.5.build.0030 – WORK-BUILD

- Quittierbare Gesundheitswarnungen werden in einer sitzungsbezogenen Historie geführt.
- JSON-Export der Warnungshistorie.
- Rücksetzung konfigurierbarer Gesundheitsgrenzwerte auf Standardwerte.
- Konsolidierter JSON-Abnahmebericht mit Gesundheitsstatus, Betriebsübersicht, Trend, Diagnose und Warnungshistorie.
- Neue Audit-Aktion `password_action_sync_health_thresholds_reset`.

## Neue Routen

- `POST /admin/security/password-actions/sync-health-thresholds-reset`
- `GET /admin/security/password-actions/sync-health-history.json`
- `GET /admin/security/password-actions/sync-acceptance.json`


## 5.0.0-RC.5.build.0031 – WORK-BUILD

- HTML-Abnahmeansicht ergänzt.
- Maschinenlesbare Abnahme-Checkliste als JSON ergänzt.
- Konsistenzbericht als JSON ergänzt.
- Abnahmebericht um Checkliste und Konsistenzbewertung erweitert.

## 5.0.0-RC.5.build.0032
- Manueller Abnahmevermerk, Freigabevermerk-TXT und Release-Readiness-JSON ergänzt.


## 5.0.0-RC.5.build.0033 – WORK-BUILD
- Freigabematrix, SHA-256-Abnahme-Snapshot und kontrollierter WORK/DEV/RELEASE-Statuswechsel ergänzt.

## 5.0.0-RC.5.build.0034
- Statushistorie und Übergangsbericht ergänzt.
- Kontrollierte Repository-Freigabe nach RELEASE eingeführt.

## 5.0.0-RC.5.build.0035 – WORK-BUILD
- Repository-Freigabenachweis mit SHA-256 ergänzt.
- CSV-Export der Statushistorie ergänzt.
- Abschlussprüfung der Freigabekette ergänzt.

## RC.5.build.0124 – Konsolidierungs-Hotfix 2

- Laufzeitartefakte werden vor der Distributionsintegritätsprüfung kontrolliert entfernt.
- Paketintegrität gibt fehlgeschlagene Einzelkriterien direkt auf der Konsole aus.
