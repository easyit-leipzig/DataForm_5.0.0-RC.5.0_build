# Installation – RC.5.build.0044 WORK

1. Paket außerhalb des öffentlichen Webverzeichnisses entpacken.
2. Dokumentwurzel auf `public/` setzen, sofern die Zielumgebung dies unterstützt.
3. PHP-Erweiterungen und Schreibrechte mit dem Diagnosecenter prüfen.
4. Datenbank und Benutzer mit `utf8mb4` anlegen.
5. lokale Konfiguration aus dem bereitgestellten Beispiel erstellen; keine Zugangsdaten in das Paket schreiben.
6. Migrationen über `database/migrations/migrate.php` ausführen.
7. ersten Administrator kontrolliert anlegen und Standardzugänge sofort ersetzen.
8. Login, Rollen, CSRF, Audit-Log, Paketmanager und Freigabekette testen.
9. Installations-Lock aktivieren.

Dieser WORK-Build ist noch nicht für den produktiven Einsatz freigegeben.
