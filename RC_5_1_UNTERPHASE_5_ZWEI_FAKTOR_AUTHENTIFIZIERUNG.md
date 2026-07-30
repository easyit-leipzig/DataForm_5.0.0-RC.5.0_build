# DataForm 5.0.0-RC.5.1.5

## Unterphase 5 – Zwei-Faktor-Authentifizierung

Enthalten sind optionale TOTP-Authentifizierung, Einrichtungsseite, zweite Login-Stufe und acht einmal verwendbare Backup-Codes. Vor dem Einsatz auf einer bestehenden Datenbank ist `database/releases/rc_5_1_5_upgrade.sql` auszuführen.

Die Einrichtung erfolgt nach der Anmeldung unter `/account/2fa`. Der angezeigte Schlüssel kann in einer TOTP-App manuell eingetragen werden. Backup-Codes werden ausschließlich unmittelbar nach der Aktivierung im Klartext angezeigt; in der Datenbank liegen nur Passwort-Hashes.
