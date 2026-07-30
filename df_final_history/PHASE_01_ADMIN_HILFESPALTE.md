# easyDidak – Phase 1: Dokumentationsgestützte Adminhilfe

## Ziel

Die Admin-Startseite zeigt zu jeder vorhandenen Funktion eine zweite Spalte **Hilfe** an. Die Hilfetexte werden aus den bereits vorhandenen Markdown-Dokumentationen gelesen. Dadurch müssen grundlegende Bedienhinweise nicht zusätzlich und unabhängig in der Oberfläche gepflegt werden.

## Umgesetzte Bereiche

- Datenbankstatus
- Tabellenverwaltung / DataForm-Modul
- DataForm-Designer
- Relationen-Designer
- Schema- und Migrationsmanager

## Technische Umsetzung

Neu hinzugefügt wurde:

```text
app/Services/DocumentationHelp.php
```

Der Dienst:

1. öffnet eine definierte Markdown-Datei,
2. sucht den zugeordneten Dokumentationsabschnitt,
3. entfernt Markdown-Steuerzeichen und Codeblöcke,
4. begrenzt den Text auf eine für die Oberfläche geeignete Länge,
5. verwendet einen Ersatztext, falls Datei oder Abschnitt fehlen.

Geändert wurden:

```text
app/Controllers/AdminController.php
app/Views/admin/dashboard.php
public/assets/css/app.css
```

## Aufruf

```text
http://localhost/easy_didak/admin
```

## Prüfung

Auf der Adminseite muss für jede angezeigte Funktion rechts eine Hilfe erscheinen. Unter jedem Hilfetext wird die verwendete Dokumentationsquelle eingeblendet.

## Abgrenzung

Diese Phase 1 erweitert zunächst ausschließlich die Admin-Startseite. Die Unterseiten der Tabellen-, Formular-, Relationen-, Paket- und Migrationsverwaltung können in nachfolgenden Phasen nach demselben Prinzip feld- und aktionsbezogen erweitert werden.
