# DataForm 5.0.0-RC.5.1.6

## RC.5.1 – Unterphase 6: Vertrauenswürdige Geräte und 2FA-Wiederherstellung

- Ein erfolgreich per TOTP oder Backup-Code bestätigtes persönliches Gerät kann 30 Tage als vertrauenswürdig markiert werden.
- Im Browser liegt nur ein zufälliger Selektor/Validator-Cookie; in der Datenbank wird ausschließlich der SHA-256-Hash des Validators gespeichert.
- Benutzer können einzelne oder alle vertrauenswürdigen Geräte widerrufen.
- Backup-Codes können neu erzeugt werden; vorherige Codes verlieren sofort ihre Gültigkeit.
- Administratoren können bei verlorenem Authenticator-Zugang die 2FA-Konfiguration eines Benutzers vollständig zurücksetzen.
- Der administrative Reset löscht TOTP-Schlüssel und Backup-Codes und widerruft sämtliche vertrauenswürdigen Geräte.

## Upgrade

Vor dem Einsatz auf einer vorhandenen Datenbank `database/releases/rc_5_1_6_upgrade.sql` importieren.
