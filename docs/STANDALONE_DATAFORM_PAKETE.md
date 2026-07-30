# easyDidak – Standalone-DataForm-Pakete

## 1. Ziel

Der Paketmanager unterscheidet jetzt zwei Paketarten:

```text
easyDidak-Importpaket
Standalone-Paket
```

Das Importpaket installiert eine DataForm in eine vorhandene easyDidak-Installation.

Das Standalone-Paket erzeugt eine eigenständig ausführbare CRUD-Anwendung, die den easyDidak-Kern nicht benötigt.

## 2. Aufruf

```text
Administration
→ DataForm-Paketmanager
```

## 3. Dateinamen

Importpaket:

```text
[dataformname].php
```

Standalone-Paket:

```text
[dataformname]_standalone.php
```

## 4. Inhalt des Standalone-Pakets

Die selbstinstallierende PHP-Datei enthält:

- DataForm-Eigenschaften,
- Felddefinitionen,
- Zieltabelle,
- Relationsdefinitionen,
- optional Startdaten,
- optional Relationstabellen und Stammdaten,
- Installationsroutine,
- eigenständige PDO-Runtime,
- Formularrenderer,
- Datensatzliste,
- Anlegen, Bearbeiten und Löschen,
- CSRF-Schutz,
- CSS-Assets,
- Konfigurationsdatei,
- README.

## 5. Voraussetzungen

```text
PHP 8.2 oder neuer
PDO-MySQL
MariaDB oder MySQL
Schreibrechte im Installationsverzeichnis
```

Eine easyDidak-Installation ist für den Standalone-Modus nicht erforderlich.

## 6. Installation

```text
1. [dataformname]_standalone.php hochladen
2. Datei im Browser öffnen
3. Datenbankzugang eintragen
4. INSTALLIEREN eingeben
5. Installation ausführen
6. [dataformname]/index.php öffnen
7. Installer löschen
```

Die Installation erzeugt:

```text
[dataformname]/
├── index.php
├── config.php
├── README.txt
└── assets/
    └── app.css
```

## 7. CRUD-Funktionen

Die Standalone-Anwendung berücksichtigt serverseitig:

```text
allow_create
allow_update
allow_delete
```

Damit werden gesperrte Aktionen nicht nur ausgeblendet, sondern auch bei einem direkten POST-Aufruf nicht ausgeführt.

## 8. Unterstützte Felder

Die erste Standalone-Runtime unterstützt direkt:

- normale Eingabefelder,
- Textareas,
- Select-Felder mit Relationstabellen,
- Pflichtfelder,
- Platzhalter,
- Hilfetexte,
- schreibgeschützte und unsichtbare Felder.

Die Anzeige verwendet:

- `form_title`,
- `description`,
- `show_description`,
- `submit_label`,
- `success_message`,
- `records_per_page`.

## 9. Exportoptionen

### Haupttabellendaten

Bis zu 500 Datensätze der Haupttabelle können als Startdaten übernommen werden.

### Relationsdaten

Optional werden die unmittelbar verwendeten Relationstabellen einschließlich Tabellenschema und bis zu 500 Datensätzen übernommen.

### Bestehendes Zielverzeichnis

Der Installer überschreibt ein bestehendes Zielverzeichnis nur nach ausdrücklicher Aktivierung.

## 10. Sicherheit

- CSRF-Schutz in der erzeugten CRUD-Anwendung,
- echte PDO-Prepared-Statements,
- deaktivierte emulierte Prepared Statements,
- SQL-Bezeichnerprüfung,
- keine freie SQL-Eingabe,
- Installationsbestätigung mit `INSTALLIEREN`,
- Hinweis zum Löschen des Installers,
- Datenbankzugang nur in der lokal erzeugten `config.php`.

Die `config.php` muss auf dem Zielserver vor öffentlichem Download geschützt sein. Bei Apache wird empfohlen, den direkten Zugriff auf PHP-Konfigurationsdateien grundsätzlich zu unterbinden.

## 11. Bewusste Grenzen der ersten Standalone-Runtime

Noch nicht vollständig enthalten sind:

- n:m-Bearbeitung in der Standalone-Oberfläche,
- abhängige Select-Felder per Ajax,
- Datei- und Bilduploads,
- Benutzeranmeldung,
- Rollen- und Rechteverwaltung,
- Mehrsprachigkeit,
- Paketupgrade und Rollback,
- automatische Anpassung einer bereits abweichenden Zieltabelle,
- Export rekursiver Relationsketten über mehrere Ebenen.

Die zugehörigen Metadaten bleiben im Paket enthalten, werden von der ersten Runtime jedoch noch nicht in allen Fällen interaktiv bearbeitet.

## 12. Technische Abgrenzung

### Importpaket

```text
benötigt easyDidak
installiert DataForm-Metadaten
nutzt easyDidak-Router, Controller und Renderer
```

### Standalone-Paket

```text
benötigt easyDidak nicht
installiert eine eigene Mini-Runtime
besitzt eigenen CRUD-Controller im erzeugten index.php
besitzt eigene Konfiguration und Assets
```

## 13. Testprotokoll

1. einfache DataForm mit Textfeldern exportieren,
2. in eine leere Testdatenbank installieren,
3. Datensatz anlegen,
4. Datensatz bearbeiten,
5. Datensatz löschen,
6. `allow_delete=0` exportieren und direkten Löschversuch prüfen,
7. Select-Feld mit Relationstabelle exportieren,
8. Relationsdaten mitnehmen,
9. Select-Auswahl prüfen,
10. Installer löschen.

## 14. Einordnung

Damit ist Punkt 4 der Phase-12-Abschlussliste umgesetzt:

```text
Paketmanager vervollständigen und eigenständige Laufzeit klar abgrenzen
```

Der nächste Schritt ist Punkt 5:

```text
Paketabhängigkeiten vollständig und rekursiv exportieren
```
