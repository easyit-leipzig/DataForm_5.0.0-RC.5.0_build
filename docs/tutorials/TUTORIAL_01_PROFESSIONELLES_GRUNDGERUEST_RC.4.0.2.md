# easyDidak – Grundgerüst RC.4.0.2

## Korrektur des Fehlers „403 Forbidden“ beim Klick auf Administration

### Tatsächliche Ursache

Die Startseite konnte unter folgender Adresse geöffnet werden:

```text
http://localhost/easy_didak
```

Der bisherige Link war jedoch relativ definiert:

```html
<a href="admin">Administration öffnen</a>
```

Da der Ausgangs-URL keinen abschließenden Schrägstrich enthielt, konnte der Browser
diesen Link als folgenden Pfad interpretieren:

```text
http://localhost/admin
```

Damit wurde nicht die Route des Projekts `easy_didak`, sondern ein Verzeichnis direkt
unterhalb von `htdocs` aufgerufen. Je nach Apache-Konfiguration führte das zu:

```text
403 Forbidden
You don't have permission to access this resource.
```

## Änderungen in RC.4.0.2

1. Der Projekt-Basispfad wird in `index.php` dynamisch ermittelt.
2. Aufrufe ohne abschließenden Schrägstrich werden kanonisch umgeleitet:
   `http://localhost/easy_didak` → `http://localhost/easy_didak/`.
3. Alle Links und Stylesheets verwenden nun den absoluten Projekt-Basispfad.
4. Der Router entfernt den Projekt-Basispfad zuverlässig aus dem Request.
5. Zusätzlich existiert `admin/index.php` als Fallback, falls `mod_rewrite`
   oder `AllowOverride All` in Apache nicht aktiv ist.

## Installation

Den bisherigen Projektordner sichern oder löschen und den Ordner `easy_didak`
aus dieser ZIP-Datei vollständig nach folgendem Ziel kopieren:

```text
C:\xampp\htdocs\easy_didak
```

Danach Apache neu starten.

## Aufrufe zum Testen

```text
http://localhost/easy_didak/
http://localhost/easy_didak/admin
http://localhost/easy_didak/admin/
http://localhost/easy_didak/install/
```

Sowohl `/admin` als auch `/admin/` müssen nun die Basis-Adminoberfläche anzeigen.

## Apache-Prüfung

Falls weiterhin ein Fehler auftritt, muss in der Apache-Konfiguration für
`C:/xampp/htdocs` mindestens Folgendes gelten:

```apache
<Directory "C:/xampp/htdocs">
    AllowOverride All
    Require all granted
</Directory>
```

Außerdem muss dieses Modul aktiv sein:

```apache
LoadModule rewrite_module modules/mod_rewrite.so
```

Nach Änderungen an `httpd.conf` muss Apache vollständig neu gestartet werden.

## Wichtig

Die neue Version sollte nicht nur über die alte Installation kopiert werden.
Veraltete Ordner und Dateien könnten sonst erhalten bleiben. Deshalb:

1. bestehenden Ordner `easy_didak` umbenennen oder löschen,
2. neue ZIP vollständig entpacken,
3. Apache neu starten,
4. `http://localhost/easy_didak/` öffnen.
