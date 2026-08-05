# XAMPP-Zielumgebungsabnahme – RC.5.build.0123

Die vollständige und verbindliche Anleitung befindet sich in:

`ABNAHMEANLEITUNG_XAMPP_MARIADB_BUILD_0123.md`

Kurzablauf:

1. Paket in einen neuen Ordner unter `C:\xampp\htdocs` entpacken.
2. Apache und MariaDB im XAMPP Control Panel starten.
3. `.env.target.example` nach `.env.target` kopieren.
4. Lokalen Testzugang und eindeutiges Datenbankpräfix eintragen.
5. Sicherheitsfreigabe erst nach Kontrolle auf `YES` setzen.
6. `XAMPP_FULL_ACCEPTANCE_BUILD_0123.bat` starten.
7. Anschließend die manuellen Browserprüfungen durchführen.
8. `ABNAHMEERGEBNIS_BUILD_0123_TEMPLATE.md` ausfüllen.

Bestanden ist der Build nur mit `FAIL: 0`, `BLOCKED: 0` und vollständig erfolgreicher manueller Abnahme.
