# Unterstützte Umgebung

| Komponente | Mindeststand | Referenz für die Abnahme | Hinweis |
|---|---:|---:|---|
| PHP | 8.2 | 8.4 | PHP 8.2 nur für bestehende XAMPP-Systeme |
| MariaDB | 10.4 | aktuelle unterstützte MariaDB-Version | Clean-, Upgrade- und Rollbacktest erforderlich |
| Webserver | Apache 2.4 | Apache 2.4 mit `mod_rewrite` | `.htaccess` muss zugelassen sein |
| Browser | aktueller Chromium/Firefox | aktuelle stabile Version | Hilfeframe visuell prüfen |
| Zeichensatz | utf8mb4 | utf8mb4 | Datenbank und Verbindung einheitlich konfigurieren |

Für eine produktive Bereitstellung wird HTTPS vorausgesetzt.
