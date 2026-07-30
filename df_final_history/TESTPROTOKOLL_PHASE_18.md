# Testprotokoll Phase 18

## Automatisch geprüft

1. Auth-Kern vorhanden: bestanden
2. Audit-Log vorhanden: bestanden
3. Login-Controller vorhanden: bestanden
4. Login- und Logoutrouten registriert: bestanden
5. zentraler Adminschutz vorhanden: bestanden
6. Installations-Lock vorhanden: bestanden
7. Produktionsdebug in `.env.example` deaktiviert: bestanden
8. Auditmigration vorhanden: bestanden
9. PHP-Syntaxprüfung: bestanden
10. Routenprüfung: 65 registrierte Routen, keine fehlenden Adminpfade

## In XAMPP manuell zu prüfen

1. Neuinstallation und Anlage des ersten Administrators
2. erneuter Installeraufruf liefert HTTP 403
3. falsches Passwort wird abgewiesen
4. inaktiver Benutzer wird abgewiesen
5. erfolgreicher Login leitet nach `/admin`
6. `viewer` kann lesen, aber keine POST-Aktion ausführen
7. `editor` kann Datensätze bearbeiten, aber keine Tabellen oder Pakete verändern
8. `admin` kann alle Adminfunktionen verwenden
9. Logout beendet die Sitzung
10. Audit-Datensätze werden geschrieben
11. Sitzung läuft nach konfigurierter Inaktivität ab
12. bei HTTPS ist `SESSION_SECURE=true` wirksam
