# easyDidak – Rollback- und Wiederherstellungsstrategie

## 1. Ziel

RC.4.23.0 ergänzt den Importinstaller um eine kontrollierte Rücknahme erfolgreicher Paketinstallationen.

Vor der Installation wird ein Sicherungsdatensatz erzeugt. Nach der Installation erhält der Benutzer einen zufälligen Rollback-Schlüssel.

## 2. Gesicherte Informationen

```text
neu angelegte Tabellen
vorherige DataForm
vorherige Felddefinitionen
Primärschlüssel der importierten Paketdatensätze
installierter DataForm-Name
installierte Haupttabelle
```

Die Sicherung wird im Installationsprotokoll unter:

```text
backup_json
```

gespeichert.

## 3. Neue Protokollfelder

```text
backup_json
rollback_token
rolled_back_at
rollback_result_json
```

## 4. Rollback-Schlüssel

Nach erfolgreicher Installation wird ein kryptografisch zufälliger Schlüssel erzeugt:

```php
bin2hex(random_bytes(32))
```

Der Schlüssel besitzt 64 hexadezimale Zeichen.

Ohne passenden Schlüssel wird keine Rücknahme ausgeführt.

## 5. Rollback-Ablauf

```text
1. Installationsprotokoll laden
2. Status und Rollback-Schlüssel prüfen
3. installierte DataForm entfernen
4. vorherige DataForm wiederherstellen
5. vorherige Felddefinitionen wiederherstellen
6. identifizierbare Paketdatensätze löschen
7. optional neu erzeugte Tabellen löschen
8. Protokoll auf rolled_back setzen
9. Rollback-Ergebnis speichern
```

## 6. Datenbereinigung

Paketdatensätze werden nur dann automatisch gelöscht, wenn die Zieltabelle einen Primärschlüssel besitzt und die Paketdaten alle Primärschlüsselwerte enthalten.

Damit werden keine Datensätze anhand unsicherer Textvergleiche gelöscht.

Für Abhängigkeitstabellen gilt dieselbe Regel.

## 7. Tabellenlöschung

Neu angelegte Tabellen werden standardmäßig nicht gelöscht.

Die Löschung muss ausdrücklich aktiviert werden:

```text
Vom Paket neu angelegte Tabellen ebenfalls löschen
```

Die Tabellen werden in umgekehrter Erstellungsreihenfolge gelöscht, damit abhängige Tabellen zuerst entfernt werden können.

## 8. Transaktionsgrenze

DataForm-Metadaten und löschbare Paketdatensätze werden innerhalb einer Datenbanktransaktion zurückgenommen.

DDL-Anweisungen wie:

```sql
CREATE TABLE
DROP TABLE
```

sind bei MariaDB/MySQL nicht vollständig transaktional. Deshalb erfolgt die optionale Tabellenlöschung erst nach erfolgreicher Wiederherstellung der Metadaten.

## 9. Wiederherstellung einer ersetzten DataForm

Vor dem Ersetzen werden gespeichert:

```text
dataform_forms
dataform_fields
```

Beim Rollback wird die installierte DataForm gelöscht und die vorherige Konfiguration mit einer neuen internen ID rekonstruiert.

Die Feldzuordnungen werden an diese neue ID angepasst.

## 10. Wiederholschutz

Ein Rollback wird blockiert, wenn:

- die Installation nicht erfolgreich war,
- der Rollback-Schlüssel falsch ist,
- keine Sicherungsdaten vorhanden sind,
- die Installation bereits zurückgenommen wurde.

Nach erfolgreicher Rücknahme wird gesetzt:

```text
status = rolled_back
rolled_back_at = aktueller Zeitpunkt
```

## 11. Migration

```text
database/migrations/20260728_1500_package_rollback.migration.php
```

Ausführung:

```bash
php database/migrations/migrate.php migrate
```

## 12. Selbstständige Schemaergänzung

Der Installer prüft zusätzlich selbst, ob die neuen Protokollfelder vorhanden sind.

Fehlende Spalten werden mit kontrollierten `ALTER TABLE`-Anweisungen ergänzt. Dadurch bleiben auch bereits erzeugte RC.4.22.0-Installationsumgebungen verwendbar.

## 13. Testfälle

### Neue DataForm

1. Paket installieren.
2. Rollback ohne Tabellenlöschung ausführen.
3. DataForm muss entfernt sein.
4. Tabellen müssen bestehen bleiben.

### Ersetzte DataForm

1. bestehende DataForm sichern,
2. Paket mit Ersetzungsoption installieren,
3. Rollback ausführen,
4. ursprüngliche DataForm und Felder vergleichen.

### Paketdaten mit Primärschlüssel

1. Startdaten importieren,
2. Rollback ausführen,
3. Paketdatensätze müssen gelöscht sein.

### Tabelle ohne Primärschlüssel

1. Paketdaten importieren,
2. Rollback ausführen,
3. Datensätze dürfen nicht automatisch gelöscht werden.

### Falscher Schlüssel

Erwartung:

```text
Der Rollback-Schlüssel ist ungültig.
```

### Zweiter Rollback

Erwartung:

```text
Diese Installation wurde bereits zurückgenommen.
```

## 14. Grenzen

Nicht vollständig automatisch rücknehmbar sind:

- Änderungen an bereits vorhandenen Tabellenschemata,
- Datensätze ohne sichere Primärschlüsselidentität,
- Daten, die nach der Installation fachlich verändert wurden,
- externe Dateien oder Uploads,
- Änderungen anderer Anwendungen während des Installationszeitraums.

Für produktive Systeme bleibt ein vollständiges Datenbankbackup vor größeren Paketinstallationen erforderlich.

## 15. Einordnung

Damit ist Punkt 9 umgesetzt:

```text
Rollback- und Wiederherstellungsstrategie für Paketinstallationen
```

Der nächste Schritt ist Punkt 10:

```text
Paketimport als zentrale Adminfunktion statt Einzeldatei-Installer
```
