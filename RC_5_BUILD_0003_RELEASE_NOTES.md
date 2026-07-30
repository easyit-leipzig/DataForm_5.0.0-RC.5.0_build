# DataForm 5.0.0-RC.5.build.0003

## Schwerpunkt
Erzwungene Administrator-2FA und erweitertes Sicherheitsdashboard.

## Änderungen
- globale Richtlinie `admin_2fa_required` wird auf geschützten Adminrouten durchgesetzt
- kontobezogene Pflicht über `users.force_2fa`
- verpflichtete Konten ohne aktive 2FA werden zur Einrichtung umgeleitet
- Deaktivierung verpflichtender 2FA wird verhindert
- Dashboard zeigt Administratoren ohne 2FA, aktive Sitzungen und vertrauenswürdige Geräte
- Richtlinienänderungen werden in `security_policy_history` historisiert

## Upgrade
`database/releases/rc_5_build_0003_upgrade.sql` einmal in der bestehenden Datenbank ausführen.
