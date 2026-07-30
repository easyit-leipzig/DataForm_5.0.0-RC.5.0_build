# DataForm 5.0.0-RC.5.1.7

## RC.5.1 – Unterphase 7: Sitzungsverwaltung

- serverseitige Registrierung erfolgreicher Anmeldesitzungen
- eigene Übersicht unter `/account/sessions`
- Widerruf einzelner und aller anderen eigenen Sitzungen
- administrative Übersicht unter `/admin/sessions`
- sofortiges Abmelden einzelner Sitzungen oder aller Sitzungen eines Kontos
- Speicherung ausschließlich eines SHA-256-Hashes des zufälligen Sitzungstokens
- IP-Adresse, Browserkennung, Beginn, letzte Aktivität und Ablaufzeit
- Audit-Protokollierung aller Widerrufe

## Upgrade

Vor der ersten Anmeldung auf einer bestehenden Installation ausführen:

`database/releases/rc_5_1_7_upgrade.sql`
