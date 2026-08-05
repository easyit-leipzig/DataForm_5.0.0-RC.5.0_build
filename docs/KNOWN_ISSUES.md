# Bekannte Einschränkungen – DataForm 5.0.0-RC.5.build.0122

## Verbindlicher Status

Dieser Stand ist ein **WORK-BUILD** und nicht für Produktion freigegeben.

## Noch lokal nachzuweisende Punkte

1. Vollständiger Lauf unter Windows/XAMPP mit aktivierten PHP-Erweiterungen `pdo_mysql`, `mbstring` und `zip`.
2. Clean-Installation auf leerer MariaDB-Testdatenbank.
3. Demo-Installation.
4. Upgrade der enthaltenen RC.4-Baseline auf RC.5.
5. Absichtlich fehlgeschlagene Installation mit anschließendem Rollback.
6. Schema- und Datenvergleich nach Upgrade und Rollback.
7. Browser-Smoke-Test für Rollen `admin`, `editor` und `viewer`.

Diese Punkte sind nicht als Programmfehler markiert. Sie sind externe Abnahmen, die auf der Zielumgebung ausgeführt und durch erzeugte Ergebnisdateien belegt werden müssen.
