# RC.5.1 – Unterphase 3

## Umgesetzt
- administrative Sicherheitsübersicht
- Login-Historie aus dem Audit-Log
- Filter nach Zeitraum, Status und Benutzername
- Kennzahlen für erfolgreiche und fehlgeschlagene Logins der letzten 24 Stunden
- Anzeige unterschiedlicher Quell-IP-Adressen bei Fehlanmeldungen
- Übersicht gesperrter, deaktivierter oder auffälliger Benutzerkonten
- Direktlink zur Benutzerbearbeitung und Entsperrung
- Zugriff ausschließlich für Administratoren

## Datenbank
Es ist keine neue Tabelle erforderlich. Die Funktion verwendet `audit_logs` und die bereits in RC.5.1.2 erweiterten Felder der Tabelle `users`.
