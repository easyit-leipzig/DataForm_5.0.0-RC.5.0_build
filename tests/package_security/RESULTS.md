# Phase 20 – Paket-Sicherheitstest

- Bestanden: **11**
- Fehlgeschlagen: **0**

| Status | Prüfung | Detail |
|---|---|---|
| PASS | Gültiges Manifest akzeptiert |  |
| PASS | Manipulierter Hash wird blockiert | SHA-256-Integritätsprüfung fehlgeschlagen. |
| PASS | Gültige CREATE-TABLE-Anweisung akzeptiert |  |
| PASS | Mehrfachanweisung wird blockiert | Pro Tabellendefinition ist genau eine SQL-Anweisung zulässig. |
| PASS | Falsches CREATE-TABLE-Ziel wird blockiert | CREATE-TABLE-Ziel stimmt nicht mit dem Manifest überein. |
| PASS | Standalone-Paket wird blockiert | Nur zentrale easyDidak-Importpakete sind zulässig. |
| PASS | Unbekannter Umschlagschlüssel wird blockiert | Paketumschlag enthält unbekannte Schlüssel: evil |
| PASS | Zu viele Seed-Datensätze werden blockiert | Das Paket enthält mehr als 5000 Seed-Datensätze. |
| PASS | Falsche Erweiterung wird blockiert | Zulässig sind ausschließlich DataForm-Pakete mit der Endung .php oder .edpkg. |
| PASS | Übergroßer Upload wird blockiert | Die Paketdatei überschreitet das erlaubte Uploadlimit von 1,0 MiB. |
| PASS | Falscher Dateikopf wird blockiert | Das Paket besitzt keinen gültigen PHP-Paketkopf. |
