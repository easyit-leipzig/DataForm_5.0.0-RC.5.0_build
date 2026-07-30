# Phase 25 – Release-Gate und finale Freigabeautomatisierung

## Ziel
Alle automatischen Prüfungen und die noch erforderlichen manuellen XAMPP-/MariaDB-Abnahmen werden in einer einzigen, nachvollziehbaren Freigabeentscheidung zusammengeführt.

## Aufruf
- Browser: `/admin/release-gate`
- CLI: `php tools/release_gate.php`

## Manuelle Bestätigung
Beispiel: `php tools/release_gate.php --approve database_acceptance "XAMPP-Test am 30.07.2026 bestanden"`

Zulässige Schlüssel: `database_acceptance`, `browser_routes`, `role_matrix`, `package_roundtrip`, `help_frame`, `https`.

Die finale Kennzeichnung ohne `pre` ist erst erlaubt, wenn die Entscheidung `freigabefähig` lautet.
