# DataForm 5.0.0-RC.5.build.0005

## Schwerpunkt

Sicherheitsstufenabhängige Sitzungs-, Geräte- und Passwortregeln.

## Änderungen

- Neue zentrale Klasse `SecurityProfile` mit den Stufen Basis, Standard, Erhöht und Kritisch.
- Effektive Richtlinien kombinieren die globale Sicherheitskonfiguration mit der Kontostufe; der jeweils strengere Wert gilt.
- Sitzungsgrenzen:
  - Basis: 60 Minuten inaktiv / 12 Stunden absolut
  - Standard: 30 Minuten inaktiv / 8 Stunden absolut
  - Erhöht: 15 Minuten inaktiv / 4 Stunden absolut
  - Kritisch: 10 Minuten inaktiv / 2 Stunden absolut
- Passwort-Mindestlängen:
  - Basis und Standard: mindestens 12 Zeichen
  - Erhöht: mindestens 14 Zeichen
  - Kritisch: mindestens 16 Zeichen
- Trusted Devices:
  - Basis und Standard: höchstens 30 Tage
  - Erhöht: höchstens 14 Tage
  - Kritisch: deaktiviert
- Das 2FA-Formular zeigt die tatsächlich zulässige Vertrauensdauer an.
- Sitzungsregister und PHP-Sitzungsprüfung verwenden dieselben effektiven Kontorichtlinien.

## Datenbank

Keine Schemaänderung erforderlich. Die vorhandene Spalte `users.security_level` aus Build 0004 wird verwendet.
