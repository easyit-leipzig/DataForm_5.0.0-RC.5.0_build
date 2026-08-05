# Reale XAMPP-/MariaDB-Abnahme
## DataForm 5.0.0-RC.5.build.0123

## 1. Zweck

Dieser Build dient dem praktischen Nachweis, dass DataForm unter einer realen lokalen XAMPP-/MariaDB-Umgebung vollständig installiert, aktualisiert, bedient und zurückgesetzt werden kann.

Build 0123 ist zunächst ein **ACCEPTANCE-BUILD**. Er gilt erst als erfolgreich abgenommen, wenn:

- der automatisierte Lauf mit Exitcode `0` endet,
- `FAIL: 0` ausgegeben wird,
- `BLOCKED: 0` ausgegeben wird,
- die manuellen Browserprüfungen bestanden sind,
- das Ergebnisprotokoll vollständig ausgefüllt wurde.

## 2. Sicherheitswarnung

Die Datenbanktests sind destruktiv. Sie dürfen ausschließlich auf einer lokalen Testinstallation laufen.

Verwenden Sie niemals:

- eine Produktivdatenbank,
- eine Datenbank mit wichtigen Daten,
- einen extern erreichbaren Datenbankserver,
- ein gemeinsames Tabellenpräfix mit einer bestehenden Installation.

Der Test löscht und erstellt ausschließlich Datenbanken mit dem in `.env.target` festgelegten Testpräfix. Prüfen Sie dieses Präfix vor der Freigabe sorgfältig.

## 3. Voraussetzungen

Erforderlich sind:

- Windows mit XAMPP,
- Apache gestartet,
- MariaDB/MySQL gestartet,
- PHP wird automatisch unter `D:\xampp\php\php.exe`, `C:\xampp\php\php.exe` oder über den System-PATH gesucht,
- aktivierte PHP-Erweiterungen `pdo_mysql`, `mbstring` und `zip`,
- lokaler MariaDB-Benutzer mit Berechtigung zum Anlegen und Löschen von Testdatenbanken,
- Sicherung des bisherigen DataForm-/RC.4-Teststands.

### PHP-Erweiterungen prüfen

Öffnen Sie die XAMPP-Shell und führen Sie bei deiner Installation aus:

```bat
D:\xampp\php\php.exe -m
```

Bei einer Installation auf Laufwerk C lautet der entsprechende Befehl:

```bat
C:\xampp\php\php.exe -m
```

In der Ausgabe müssen mindestens erscheinen:

```text
pdo_mysql
mbstring
zip
```

Die tatsächlich verwendete Konfigurationsdatei lässt sich so anzeigen:

```bat
D:\xampp\php\php.exe --ini
```

Fehlende Erweiterungen werden in der dort angegebenen `php.ini` aktiviert. Bei deiner Installation ist dies normalerweise `D:\xampp\php\php.ini`. Entfernen Sie das führende Semikolon der jeweiligen `extension=`-Zeile und starten Sie Apache neu.

### Automatische XAMPP-Pfaderkennung

Der Starter `XAMPP_FULL_ACCEPTANCE_BUILD_0123.bat` prüft nacheinander:

1. die optionale Variable `XAMPP_ROOT`,
2. `D:\xampp`,
3. `C:\xampp`,
4. `php.exe` aus dem System-PATH,
5. eine manuelle Pfadeingabe.

Für `D:\xampp` ist keine Änderung am Starter erforderlich. Optional kann der Pfad ausdrücklich gesetzt werden:

```bat
set XAMPP_ROOT=D:\xampp
XAMPP_FULL_ACCEPTANCE_BUILD_0123.bat
```

## 4. Paket bereitstellen

1. Das ZIP in einen neuen Ordner entpacken.
2. Den enthaltenen Ordner beispielsweise nach

```text
D:\xampp\htdocs\dataform5_rc5_0123
```

kopieren.
3. Nicht über einen alten Projektordner entpacken.
4. Sicherstellen, dass keine `.env.target` aus einem früheren Lauf übernommen wurde.

## 5. Prüfsumme kontrollieren

Im Download liegt eine separate `.sha256`-Datei. Unter PowerShell:

```powershell
Get-FileHash .\DataForm_5.0.0-RC.5.build.0123-ACCEPTANCE.zip -Algorithm SHA256
```

Der ausgegebene Wert muss mit der bereitgestellten SHA-256-Datei übereinstimmen.

## 6. Datenbankzugang konfigurieren

Im Projektordner:

```bat
copy .env.target.example .env.target
```

Öffnen Sie `.env.target` und prüfen Sie mindestens:

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_USERNAME=root
DB_PASSWORD=
EASYDIDAK_TEST_PREFIX=dataform_rc5_0123_test
EASYDIDAK_TEST_ALLOW_DESTRUCTIVE=NO
```

### Verbindliche Reihenfolge

1. Zugangsdaten eintragen.
2. Testpräfix eindeutig setzen.
3. Sicherstellen, dass keine vorhandene wichtige Datenbank dieses Präfix verwendet.
4. Erst danach ändern:

```dotenv
EASYDIDAK_TEST_ALLOW_DESTRUCTIVE=YES
```

## 7. Automatisierte Gesamtabnahme starten

Doppelklicken Sie im Projektordner auf:

```text
XAMPP_FULL_ACCEPTANCE_BUILD_0123.bat
```

Alternativ in der Eingabeaufforderung:

```bat
cd /d D:\xampp\htdocs\dataform5_rc5_0123
XAMPP_FULL_ACCEPTANCE_BUILD_0123.bat
```

Der Starter führt in dieser Reihenfolge aus:

1. Prüfung der PHP-Erweiterungen,
2. Datenbank-Gesamtabnahme,
3. Neuinstallations-, Upgrade- und Rollbacktests,
4. Installationsvergleich,
5. Datenbank-Abnahmestatus,
6. Abschluss-Gate.

### Exitcodes

- `0`: automatisierter Teil bestanden,
- `1`: mindestens ein Test fehlgeschlagen,
- `3`: Test blockiert, meist wegen fehlender Konfiguration oder Sicherheitsfreigabe.

Ein Lauf mit Exitcode `3` ist nicht fehlgeschlagen, aber auch nicht bestanden. Die Blockade muss behoben und der Lauf wiederholt werden.

## 8. Automatisierte Ergebnisse bewerten

Die Abnahme gilt nur als automatisiert bestanden, wenn am Ende sinngemäß erscheint:

```text
[PASS] Automatisierte XAMPP-/MariaDB-Abnahme für Build 0123 abgeschlossen.
```

Zusätzlich müssen die erzeugten Testberichte zeigen:

```text
FAIL: 0
BLOCKED: 0
```

Kopieren Sie die Ergebnisangaben in:

```text
ABNAHMEERGEBNIS_BUILD_0123_TEMPLATE.md
```

und speichern Sie die ausgefüllte Datei als:

```text
ABNAHMEERGEBNIS_BUILD_0123.md
```

## 9. Manuelle Browserabnahme

Öffnen Sie abhängig vom Installationspfad:

```text
http://localhost/dataform5_rc5_0123/
```

### 9.1 Neuinstallation

- Installer aufrufen.
- Verbindung zur vorgesehenen Testdatenbank herstellen.
- Installation vollständig durchführen.
- Prüfen, dass keine PHP-Warnung oder Exception sichtbar ist.
- Prüfen, dass der Installations-Lock erzeugt wurde.

### 9.2 Anmeldung und Rollen

Mindestens folgende Rollen prüfen:

- `admin`: vollständiger administrativer Zugriff,
- `editor`: Bearbeitung nur im freigegebenen Umfang,
- `viewer`: ausschließlich lesender Zugriff.

Für jede Rolle prüfen:

- Login,
- sichtbare Navigation,
- erlaubte Aktionen,
- verweigerte Aktionen,
- Logout,
- erneuter Zugriff auf geschützte URLs nach Logout.

### 9.3 CRUD-Test

In einer ausschließlich für die Abnahme angelegten Testtabelle:

1. Tabelle erstellen.
2. Text-, Zahlen-, Datums- und Auswahlfeld anlegen.
3. Feldbezeichnung ändern.
4. Datensatz anlegen.
5. Datensatz bearbeiten.
6. Datensatz suchen.
7. Datensatz löschen.
8. Testtabelle wieder entfernen.

### 9.4 Paketmanager

1. Testpaket exportieren.
2. ZIP und Manifest kontrollieren.
3. Exportiertes Paket erneut importieren.
4. Vorschau und Konfliktprüfung prüfen.
5. Installation ausführen.
6. Installationshistorie kontrollieren.
7. Rollback ausführen.
8. Prüfen, dass Schema und Daten auf den Ausgangszustand zurückgesetzt wurden.

### 9.5 Upgrade RC.4 → RC.5

Nur mit einer separaten Kopie der RC.4-Testdatenbank:

1. RC.4-Datenbank sichern.
2. Tabellen- und Zeilenzahlen protokollieren.
3. Upgrade auf RC.5 ausführen.
4. Schemaänderungen kontrollieren.
5. Benutzer, Rollen und Fachdaten vergleichen.
6. Anmeldung und zentrale CRUD-Wege prüfen.
7. Upgrade-Protokoll sichern.

### 9.6 Rollback

1. Vor dem Test Sicherung erzeugen.
2. Eine kontrollierte Paketänderung installieren.
3. Änderung im Schema und in den Daten nachweisen.
4. Rollback starten.
5. Schema erneut vergleichen.
6. Datensätze erneut vergleichen.
7. Prüfen, dass keine temporären Tabellen oder halbfertigen Installationsstände zurückbleiben.

## 10. Abnahmekriterien

Build 0123 ist **BESTANDEN**, wenn alle folgenden Punkte erfüllt sind:

- ZIP-Prüfsumme stimmt,
- PHP-Erweiterungen vorhanden,
- automatisierter Lauf Exitcode `0`,
- `FAIL: 0`,
- `BLOCKED: 0`,
- Neuinstallation bestanden,
- Admin-, Editor- und Viewer-Rollen bestanden,
- CRUD-Test bestanden,
- Paketexport und Paketimport bestanden,
- Upgrade RC.4 → RC.5 bestanden,
- Rollback vollständig bestanden,
- keine kritischen oder hohen offenen Fehler,
- Ergebnisprotokoll vollständig ausgefüllt.

Build 0123 ist **NICHT BESTANDEN**, sobald ein kritischer Funktions-, Datenverlust-, Rollen- oder Rollbackfehler auftritt.

## 11. Fehler dokumentieren

Für jeden Fehler festhalten:

- Testschritt,
- genaue Uhrzeit,
- erwartetes Ergebnis,
- tatsächliches Ergebnis,
- Fehlermeldung,
- betroffene URL oder Datei,
- verwendete Rolle,
- Datenbankname,
- reproduzierbare Schritte,
- relevante Logauszüge ohne Passwörter oder personenbezogene Daten.

Laufzeitlogs dürfen nicht in ein späteres Distributionspaket übernommen werden.

## 12. Abschluss und nächster Build

Nach vollständiger erfolgreicher Abnahme:

1. `ABNAHMEERGEBNIS_BUILD_0123.md` vervollständigen.
2. Testberichte unverändert archivieren.
3. Prüfsummen der Berichte erzeugen.
4. Build 0123 als `ACCEPTANCE PASSED` dokumentieren.
5. Erst danach **RC.5.build.0124 – finale Codebereinigung und Dokumentation** beginnen.

Bei Fehlern bleibt Build 0123 ein nicht bestandener Acceptance-Build. Die Korrekturen erhalten eine neue Buildnummer; ein fehlgeschlagener Stand wird nicht nachträglich überschrieben.

## Hotfix 5: Abschluss-Gate und Browser-Konfiguration

Der XAMPP-Starter verwendet für Build 0123 nun ein eigenes **Acceptance-Build-Gate**. Das allgemeine WORK-Abschluss-Gate gehört erst zu Build 0124/0125 und darf die Datenbankabnahme nicht durch veraltete Nachweise früherer Builds blockieren.

Nach erfolgreicher Datenbankabnahme wird automatisch eine `.env` für die Demo-Datenbank erzeugt:

```text
DB_DATABASE=dataform_rc5_0123_test_demo
DB_USERNAME=root
DB_PASSWORD=
```

Demo-Anmeldung:

```text
Benutzername: admin.demo
Passwort: admin
```

Weitere Rollen:

```text
editor.demo / admin
viewer.demo / admin
```

Diese Zugangsdaten sind ausschließlich für die lokale Abnahme bestimmt und müssen vor einem produktiven Einsatz ersetzt werden.
