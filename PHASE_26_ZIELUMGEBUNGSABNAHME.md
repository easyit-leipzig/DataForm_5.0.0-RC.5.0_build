# Phase 26 – Geführte Zielumgebungsabnahme

Phase 26 ergänzt unter `/admin/acceptance-wizard` einen administrativen Assistenten für die sechs realen Freigabeprüfungen. Eine Prüfung kann erst mit einem konkreten Nachweistext bestätigt werden. Benutzername, Zeitpunkt, Ergebnis und Bemerkung werden in `storage/release-approval.json` gespeichert und im Audit-Log protokolliert.

Der Assistent ersetzt keine reale Prüfung. Er führt durch Datenbankabnahme, Browserrouten, Rollenmatrix, Paket-Rundlauf, Hilfeframe und HTTPS-Konfiguration. Rücknahmen sind jederzeit möglich und setzen das Release-Gate erneut auf „nicht freigabefähig“.
