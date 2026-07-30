# Tutorial 1: Professionelles Grundgerüst für easyDidak

## 1. Ziel dieses Arbeitsschrittes

In diesem Arbeitsschritt wird aus dem bisherigen Minimalprojekt eine belastbare technische Grundlage für die weitere Tutorialreihe. Das Projekt erhält einen Autoloader, eine zentrale Konfigurationsverwaltung, eine gekapselte PDO-Datenbankverbindung, eine sichere Sessionverwaltung, eine einfache MVC-Struktur, ein Fehler- und Logsystem, eine Basis-Adminoberfläche sowie einen Installationsassistenten.

Das Projektverzeichnis lautet:

```text
C:\xampp\htdocs\easy_didak
```

Die Datenbank heißt:

```text
easy_didak
```

## 2. Neue Verzeichnisstruktur

```text
easy_didak/
├── app/
│   ├── Controllers/
│   ├── Core/
│   ├── Models/
│   └── Views/
│       ├── admin/
│       └── errors/
├── assets/
│   ├── css/
│   └── js/
├── config/
├── database/
├── install/
├── public/
├── storage/
│   ├── cache/
│   └── logs/
├── .env
├── .env.example
├── .htaccess
├── autoload.php
├── index.php
└── README.md
```

### Bedeutung der wichtigsten Verzeichnisse

- `app/Core`: technische Grundklassen wie Konfiguration, Datenbank, Session, Router und Logger.
- `app/Controllers`: verarbeitet Anfragen und steuert die Ausgabe.
- `app/Models`: enthält später Datenmodelle und Datenbankzugriffe.
- `app/Views`: enthält HTML-Ausgaben.
- `config`: zentrale Konfigurationsdateien.
- `database`: SQL-Dateien für Grundschema und spätere Migrationen.
- `install`: webbasierter Installationsassistent.
- `storage/logs`: interne Fehler- und Anwendungsprotokolle.
- `storage/cache`: reservierter Speicher für spätere Zwischenspeicherungen.

## 3. Autoloader

Die Datei `autoload.php` lädt Klassen automatisch nach dem PSR-4-ähnlichen Namensraumprinzip.

Beispiel:

```php
use EasyDidak\Core\Database;
```

PHP sucht die Klasse anschließend automatisch in:

```text
app/Core/Database.php
```

Dadurch müssen Klassendateien nicht mehr einzeln mit `require` eingebunden werden.

## 4. Zentrale Konfiguration mit Config.php

Die Klasse `app/Core/Config.php` erfüllt zwei Aufgaben:

1. Einlesen der lokalen `.env`-Datei.
2. Laden der PHP-Konfigurationen aus dem Ordner `config`.

Ein Konfigurationswert wird so gelesen:

```php
$databaseName = Config::get('database.database');
```

Ein Umgebungswert wird so gelesen:

```php
$appName = Config::env('APP_NAME', 'easyDidak');
```

Die Datei `.env` enthält lokale Zugangsdaten und darf bei einer späteren Veröffentlichung nicht in ein öffentliches Repository übernommen werden. Die Datei `.env.example` dient dagegen als Vorlage.

## 5. Datenbankverbindung als PDO-Singleton

Die Klasse `app/Core/Database.php` stellt genau eine PDO-Verbindung pro Programmlauf bereit.

Aufruf:

```php
$pdo = Database::connection();
```

Wichtige PDO-Einstellungen:

```php
PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
PDO::ATTR_EMULATE_PREPARES => false
```

Damit werden Datenbankfehler als Exceptions behandelt und echte vorbereitete Anweisungen verwendet.

Ein späterer Datenbankzugriff sieht beispielsweise so aus:

```php
$stmt = Database::connection()->prepare(
    'SELECT * FROM users WHERE id = :id'
);
$stmt->execute(['id' => 1]);
$user = $stmt->fetch();
```

## 6. Session.php und CSRF-Schutz

Die Klasse `app/Core/Session.php` startet die PHP-Session zentral und setzt sichere Cookie-Grundeinstellungen.

Session starten:

```php
Session::start();
```

Wert speichern:

```php
Session::set('user_id', 1);
```

Wert lesen:

```php
$userId = Session::get('user_id');
```

CSRF-Token erzeugen:

```php
$token = Session::csrfToken();
```

Im Formular:

```html
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($token) ?>">
```

Prüfung beim Absenden:

```php
if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
    http_response_code(403);
    exit('Ungültiges CSRF-Token');
}
```

## 7. MVC-Grundstruktur

MVC trennt die Anwendung in drei Verantwortungsbereiche:

- Model: Daten und Datenbankoperationen.
- View: sichtbare HTML-Ausgabe.
- Controller: Ablaufsteuerung zwischen Anfrage, Daten und Ausgabe.

Die Startseite wird beispielsweise durch `HomeController` gesteuert. Der Controller ruft die View `app/Views/home.php` auf.

```php
View::render('home', ['title' => 'easyDidak']);
```

Die Adminseite wird durch `AdminController` bereitgestellt.

## 8. Router und Front Controller

Die Datei `index.php` ist der zentrale Einstiegspunkt der Anwendung. Dort werden Konfiguration und Session geladen und die Routen registriert.

```php
$router->get('/', [HomeController::class, 'index']);
$router->get('/admin', [AdminController::class, 'index']);
```

Die `.htaccess` leitet alle nicht direkt vorhandenen Dateien und Verzeichnisse an `index.php` weiter.

Voraussetzung ist, dass Apache `mod_rewrite` aktiviert hat und für den Projektordner `AllowOverride All` zulässig ist.

## 9. Fehler- und Log-Verzeichnis

Anwendungsfehler werden über `Logger.php` nach folgendem Muster gespeichert:

```text
storage/logs/app-2026-07-27.log
```

Beispiel:

```php
Logger::error('Datenbankverbindung fehlgeschlagen', [
    'exception' => $e->getMessage()
]);
```

Der Zugriff auf `storage/logs` wird zusätzlich durch eine eigene `.htaccess` gesperrt.

Die Logdateien dürfen keine Passwörter, Session-IDs oder vollständigen personenbezogenen Datensätze enthalten.

## 10. Basis-Adminoberfläche

Die Adminoberfläche ist erreichbar unter:

```text
http://localhost/easy_didak/admin
```

Sie prüft aktuell die Datenbankverbindung und zeigt den Status an. Eine Benutzeranmeldung und Rollenprüfung folgen in einem späteren Tutorial, bevor administrative Schreibfunktionen ergänzt werden.

## 11. Installationsassistent

Der Installationsassistent ist erreichbar unter:

```text
http://localhost/easy_didak/install/
```

Er führt folgende Schritte aus:

1. Verbindung mit dem MySQL-Server herstellen.
2. Datenbank `easy_didak` anlegen, sofern sie noch nicht existiert.
3. SQL-Grundschema aus `database/schema.sql` importieren.
4. Lokale Datenbankwerte in `.env` eintragen.

Für eine normale XAMPP-Installation gelten meist folgende Werte:

```text
Host:       127.0.0.1
Port:       3306
Datenbank:  easy_didak
Benutzer:   root
Passwort:   leer
```

Nach erfolgreicher Installation sollte der Ordner `install` in einer produktiven Umgebung gelöscht oder durch eine zusätzliche Zugriffssperre geschützt werden.

## 12. Angelegte Grundtabellen

Der Installationsassistent legt zunächst zwei Tabellen an:

### app_settings

Speichert später zentrale Anwendungseinstellungen.

### users

Bereitet die spätere Anmeldung und Rollenverwaltung vor. Passwörter dürfen nur über `password_hash()` gespeichert werden.

Beispiel:

```php
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
```

## 13. Installation unter XAMPP

### Schritt 1

ZIP-Datei entpacken und den Ordner nach folgendem Ziel kopieren:

```text
C:\xampp\htdocs\easy_didak
```

### Schritt 2

Im XAMPP-Control-Panel starten:

```text
Apache
MySQL
```

### Schritt 3

Installationsassistent öffnen:

```text
http://localhost/easy_didak/install/
```

### Schritt 4

Datenbankdaten eintragen und `Installation ausführen` auswählen.

### Schritt 5

Startseite testen:

```text
http://localhost/easy_didak/
```

### Schritt 6

Adminoberfläche testen:

```text
http://localhost/easy_didak/admin
```

## 14. Prüfliste

Nach Abschluss müssen folgende Punkte erfüllt sein:

- Die Startseite wird ohne PHP-Fehler angezeigt.
- Die Adminseite zeigt `Datenbankstatus: verbunden`.
- In phpMyAdmin existiert die Datenbank `easy_didak`.
- Die Tabellen `app_settings` und `users` sind vorhanden.
- Die Datei `.env` enthält die richtigen Datenbankwerte.
- Das Verzeichnis `storage/logs` ist beschreibbar.
- Unbekannte URLs zeigen die 404-Seite.

## 15. Sicherheitsgrenzen dieses Grundgerüstes

Das Grundgerüst ist eine belastbare Entwicklungsbasis, aber noch keine vollständig abgesicherte Produktivversion. Vor administrativen Schreibzugriffen werden noch benötigt:

- Benutzeranmeldung,
- Rollen- und Rechteprüfung,
- CSRF-Prüfung für jedes schreibende Formular,
- Eingabevalidierung,
- Positivlisten für Tabellen und Felder,
- sichere Fehlerausgabe ohne interne Details,
- Sperrung oder Entfernung des Installationsassistenten.

## 16. Nächster Tutorialschritt

Im nächsten Arbeitsschritt wird die erste fachliche Tabelle über die Adminoberfläche angelegt. Dabei werden Tabellenname, Primärschlüssel, Feldtypen, Pflichtfelder, Standardwerte und Indizes schrittweise erklärt. Anschließend wird daraus die erste vollständige DataForm mit Listen-, Anlege-, Bearbeitungs- und Löschfunktion erzeugt.

## Fehlerkorrektur RC.4.0.1: HTTP 403 beim Aufruf von `/admin`

### Fehlerbild

Beim Aufruf

```text
http://localhost/easy_didak/admin
```

meldet Apache:

```text
Forbidden
You don't have permission to access this resource.
```

### Ursache

Im ursprünglichen Grundgerüst war zusätzlich zur MVC-Route `/admin` ein physischer, leerer Projektordner `admin/` vorhanden. Apache erkannte den URL-Pfad daher als echtes Verzeichnis. Weil in der Hauptdatei `.htaccess` die Verzeichnisauflistung mit

```apache
Options -Indexes
```

abgeschaltet ist und im leeren Ordner keine `index.php` vorhanden war, antwortete Apache mit HTTP 403. Der Front Controller `index.php` und damit die definierte MVC-Route wurden nicht erreicht.

### Korrektur

Der leere physische Ordner

```text
easy_didak/admin/
```

wird entfernt. Die Adminoberfläche ist keine eigenständige Verzeichnisanwendung, sondern eine Route des Front Controllers:

```php
$router->get('/admin', [AdminController::class, 'index']);
```

Nach der Entfernung greift die Rewrite-Regel aus `.htaccess`:

```apache
RewriteRule ^ index.php [QSA,L]
```

Die Anfrage wird nun an `index.php` weitergeleitet und vom `AdminController` verarbeitet.

### Manuelle Korrektur einer vorhandenen Installation

1. XAMPP muss dafür nicht beendet werden.
2. Öffne:

```text
C:\xampp\htdocs\easy_didak\
```

3. Lösche ausschließlich den leeren Ordner:

```text
C:\xampp\htdocs\easy_didak\admin\
```

4. Rufe anschließend erneut auf:

```text
http://localhost/easy_didak/admin
```

5. Sollte der Browser die alte 403-Seite zwischengespeichert haben, lade mit `Strg + F5` neu.

### Sollzustand

Im Projekt existiert weiterhin:

```text
app/Views/admin/dashboard.php
```

Nicht mehr vorhanden sein darf der zusätzliche Ordner direkt im Projektstamm:

```text
admin/
```
