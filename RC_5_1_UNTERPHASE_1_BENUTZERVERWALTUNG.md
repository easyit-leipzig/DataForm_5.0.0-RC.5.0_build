# DataForm 5.0.0-RC.5.1.1

## RC.5.1 – Unterphase 1: Benutzerverwaltung

Umgesetzt wurden vollständiges Benutzer-CRUD, Rollenwahl, Aktivierung/Sperrung, sichere Passworterneuerung, CSRF-Schutz sowie Schutz des eigenen und des letzten aktiven Administratorkontos. Sämtliche schreibenden Routen werden vom vorhandenen Audit-Log erfasst.

## Testablauf
1. Als Administrator anmelden.
2. Administration → Benutzer verwalten öffnen.
3. Benutzer für jede Rolle anlegen.
4. Konten bearbeiten, sperren und wieder aktivieren.
5. Passwort ändern und Anmeldung prüfen.
6. Selbstdeaktivierung, Rollenentzug des eigenen Administratorkontos und Löschung des letzten aktiven Administrators prüfen; diese Aktionen müssen abgewiesen werden.
