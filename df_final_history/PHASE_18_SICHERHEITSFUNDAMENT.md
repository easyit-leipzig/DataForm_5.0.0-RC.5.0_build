# Phase 18 – Sicherheitsfundament

## Stand

- Produktstand: `4.0.0-RC.5.0-pre2`
- Phase: 18
- Datum: 29.07.2026

## Umgesetzte Funktionen

### 1. Anmeldung und Abmeldung

Neue Routen:

- `GET /login`
- `POST /login`
- `POST /logout`

Passwörter werden ausschließlich über `password_verify()` geprüft. Nach erfolgreicher Anmeldung wird die Sitzungs-ID erneuert. Die Abmeldung löscht Benutzer-, Aktivitäts- und CSRF-Daten.

### 2. Rollenmodell

Unterstützte Rollen:

| Rolle | Berechtigung |
|---|---|
| `admin` | vollständige Administration einschließlich Schema, Relationen, Pakete, Migrationen und Dokumentation |
| `editor` | lesender Zugriff auf den Adminbereich sowie Erstellen, Ändern und Löschen von DataForm-Datensätzen |
| `viewer` | ausschließlich lesender Zugriff auf GET-Seiten des Adminbereichs |

Unbekannte Rollen werden sicherheitshalber als `viewer` behandelt.

### 3. Zentraler Adminschutz

Der Schutz erfolgt im Router für sämtliche Pfade unter `/admin`. Dadurch werden auch später registrierte Adminrouten automatisch geschützt. Nicht angemeldete Benutzer werden zu `/login` umgeleitet. Fehlende Rollenrechte liefern HTTP 403.

### 4. Sitzungszeitlimit

Die Standardlaufzeit ohne Aktivität beträgt 1.800 Sekunden. Konfiguration:

```env
SESSION_TIMEOUT=1800
```

### 5. Installations-Lock

Nach erfolgreicher Installation wird erzeugt:

```text
storage/installed.lock
```

Solange diese Datei besteht, liefert der Installer HTTP 403. Eine Neuinstallation verlangt damit eine bewusste manuelle Entsperrung.

Der Installer legt außerdem den ersten Administrator an. Das Passwort muss mindestens zwölf Zeichen lang sein.

### 6. Produktionskonfiguration

Die ausgelieferte `.env.example` verwendet:

```env
APP_ENV=production
APP_DEBUG=false
SESSION_SECURE=true
```

Für lokale XAMPP-Entwicklung liegt getrennt `.env.development.example` bei. Eine echte `.env` wird nicht mehr im Release-ZIP ausgeliefert.

### 7. Audit-Log

Neue Tabelle `audit_logs`. Erfasst werden:

- Benutzer-ID und Benutzername,
- Rolle,
- Aktion und Route,
- HTTP-Methode,
- Status,
- IP-Adresse,
- User-Agent,
- optionale Details,
- Zeitpunkt.

Protokolliert werden Anmeldungen, fehlgeschlagene Anmeldungen, Abmeldungen, verweigerte Autorisierungen und schreibende Adminaktionen.

### 8. Datenbankmigration

```text
database/migrations/20260729_1800_phase18_security_foundation.migration.php
```

Die Migration erweitert die Benutzertabelle und legt das Audit-Log an.

## Upgrade eines bestehenden RC.5.0-pre1-Stands

1. Dateien des neuen Stands einspielen.
2. Bestehende `.env` sichern und beibehalten.
3. Als bisheriger Administrator die Migration `20260729_1800_phase18_security_foundation` ausführen.
4. Mindestens einen aktiven Benutzer mit Rolle `admin` und gültigem `password_hash()` sicherstellen.
5. `SESSION_SECURE=false` nur lokal ohne HTTPS verwenden.
6. Login, Rollen und Abmeldung prüfen.

Beispiel zum einmaligen Erzeugen eines Passwort-Hashes:

```php
<?php echo password_hash('Ihr-sicheres-Passwort', PASSWORD_DEFAULT);
```

## Rollenprüfung

- `viewer`: POST auf jede Adminroute muss HTTP 403 liefern.
- `editor`: Datensatzaktionen sind erlaubt; Schema-, Paket-, Migrations- und Dokumentationsänderungen müssen HTTP 403 liefern.
- `admin`: sämtliche vorgesehenen Aktionen sind erlaubt.

## Durchgeführte statische Prüfungen

- alle PHP-Dateien: Syntaxprüfung bestanden,
- Phase-18-Sicherheitstest: bestanden,
- Routenprüfung: 65 Routen, keine fehlenden referenzierten Adminpfade,
- echte `.env`: aus Release entfernt,
- `.git`: aus Release entfernt.

## Noch nicht Bestandteil dieser Phase

- Benutzer-CRUD in der Adminoberfläche,
- feinere Berechtigungen pro DataForm,
- Rate Limiting für Loginversuche,
- Zwei-Faktor-Authentifizierung,
- grafische Audit-Log-Auswertung.

Diese Punkte können nach der RC-Sicherheitsabnahme ergänzt werden. Für Phase 18 ist der zentrale Zugriffsschutz vollständig hergestellt.
