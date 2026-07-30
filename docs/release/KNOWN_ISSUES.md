# Bekannte Einschränkungen – RC.5.0-pre6

Stand: 30.07.2026

## Noch extern zu bestätigen

1. Der vollständige MariaDB-Abnahmelauf aus Phase 19 muss in der Zielumgebung mit `pdo_mysql` ausgeführt werden.
2. Die Browserprüfung aller 65 Routen muss unter Apache/XAMPP mit den Rollen admin, editor und viewer protokolliert werden.
3. Der vollständige Export–Import–Rollback-Rundlauf benötigt eine reale MariaDB-Testdatenbank und Schreibrechte auf `storage/`.
4. Die Darstellung des mitscrollenden Hilfeframes muss bei den tatsächlich verwendeten Browserbreiten visuell bestätigt werden.
5. HTTPS, HSTS und `SESSION_SECURE=true` können lokal unter reinem HTTP nicht vollständig geprüft werden.

## Bewusste RC-Grenzen

- Der Router unterstützt derzeit ausschließlich exakte GET- und POST-Routen.
- Rollen sind fest auf admin, editor und viewer begrenzt.
- Eine allgemeine Rechteverwaltung pro Route ist noch nicht Bestandteil dieses RC.
- Paketdateien werden strukturell und kryptografisch auf Integrität geprüft, aber noch nicht digital signiert.
- PHP 8.2 bleibt für bestehende XAMPP-Systeme unterstützt; Referenztests mit PHP 8.4 stehen noch aus.

## PHP-Erweiterung ext-zip

Der direkte PHP-Build mit `php tools/build_release.php` benötigt ext-zip. Unter Windows können `build_release.bat` und `build_release.ps1` stattdessen PowerShell `Compress-Archive` verwenden. Der Pfad der aktiven php.ini ist im Diagnosecenter sichtbar.


## Phase 25 – Freigabestatus

Die finale Kennung `4.0.0-RC.5.0` bleibt gesperrt, solange das Release-Gate manuelle Zielumgebungsprüfungen als offen ausweist. Aufruf: `/admin/release-gate` oder `php tools/release_gate.php`.
