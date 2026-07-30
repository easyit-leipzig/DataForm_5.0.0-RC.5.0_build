# Testprotokoll Phase 24

## Automatisierbare Prüfungen

- PHP-Syntaxprüfung,
- Laufzeitprofil,
- Registrierung des Health-Endpunkts,
- Versions- und Migrationsstand,
- Dateisystem- und Sessiondiagnose,
- bestehende Sicherheits- und Paketregressionen.

## Extern unter XAMPP zu bestätigen

- `/health` liefert HTTP 200 beziehungsweise bei fehlenden Pflichtvoraussetzungen HTTP 503,
- Apache und `mod_rewrite` werden korrekt erkannt,
- Browser-PHP und CLI-PHP zeigen die erwarteten `php.ini`-Dateien,
- Sessionpfad ist für Apache beschreibbar,
- HTTPS-Erkennung arbeitet hinter dem eingesetzten Webserver oder Reverse Proxy korrekt.
