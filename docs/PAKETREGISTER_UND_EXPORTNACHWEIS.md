# easyDidak – Paketregister und Exportnachweis

## 1. Ziel

Mit RC.4.21.0 wird jeder erzeugte Paketexport dauerhaft registriert. Dadurch kann später nachvollzogen werden:

- welche DataForm exportiert wurde,
- welcher Pakettyp erzeugt wurde,
- welche Datei ausgeliefert wurde,
- welche Manifest- und Generatorversion verwendet wurde,
- welche Inhalte im Paket enthalten waren,
- welche Optionen beim Export aktiviert waren,
- welche SHA-256-Prüfsummen zum Zeitpunkt des Exports galten.

## 2. Neuer Bestandteil

```text
app/Modules/DataForm/PackageRegistry.php
```

Die Klasse erzeugt und verwaltet:

```text
dataform_package_exports
```

## 3. Gespeicherte Angaben

```text
package_id
package_type
package_version
manifest_schema_version
generator_version
form_id
form_name
table_name
filename
file_size_bytes
file_sha256
payload_sha256
manifest_sha256
content_forms
content_fields
content_relations
content_tables
content_cycles
content_seed_rows
export_options_json
exported_by
exported_at
```

## 4. Drei getrennte Prüfsummen

### Datei-SHA-256

```text
file_sha256
```

Diese Prüfsumme bezieht sich auf die vollständige heruntergeladene PHP-Paketdatei.

Sie ist die maßgebliche Prüfsumme für die spätere Kontrolle der tatsächlich ausgelieferten Datei.

### Nutzlast-SHA-256

```text
payload_sha256
```

Diese Prüfsumme schützt den fachlichen Paketinhalt.

### Manifest-SHA-256

```text
manifest_sha256
```

Diese Prüfsumme schützt Pakettyp, Versionen, Anforderungen, Fähigkeiten und Inhaltszähler.

## 5. Registrierung

Die Registrierung erfolgt nach erfolgreicher Paketerzeugung und vor der HTTP-Ausgabe.

Reihenfolge:

```text
1. Paket erzeugen
2. Manifest prüfen
3. vollständige Paketdatei hashen
4. Exportregister schreiben
5. Register-ID als HTTP-Header setzen
6. Paketdatei ausliefern
```

Zusätzlicher HTTP-Header:

```text
X-easyDidak-Export-Register-ID
```

## 6. Paketregister in der Administration

Im DataForm-Paketmanager erscheint eine neue Tabelle:

```text
Paketregister und Exportnachweise
```

Sie zeigt:

- Register-ID,
- Exportzeitpunkt,
- DataForm,
- Pakettyp,
- Dateiname,
- Dateigröße,
- gekürzte Datei-SHA-256,
- Inhaltsumfang,
- Download des Exportnachweises.

## 7. Exportnachweis

Für jeden Registereintrag kann eine TXT-Datei heruntergeladen werden.

Route:

```text
GET /admin/packages/receipt?id=[Register-ID]
```

Dateiname:

```text
[paketname]_exportnachweis_[id].txt
```

Der Nachweis enthält:

- Paket-ID,
- Pakettyp,
- Paket- und Manifestversion,
- Generatorversion,
- DataForm und Haupttabelle,
- Dateiname und Dateigröße,
- Exportzeitpunkt,
- Benutzername, soweit in der Session vorhanden,
- alle drei SHA-256-Prüfsummen,
- Inhaltszähler,
- Exportoptionen,
- lokale Prüfbefehle.

## 8. Lokale Dateiprüfung

### Windows

```bat
certutil -hashfile "paketdatei.php" SHA256
```

### Linux und macOS

```bash
sha256sum "paketdatei.php"
```

Der ausgegebene Wert muss mit `file_sha256` im Exportnachweis übereinstimmen.

## 9. Benutzerzuordnung

Soweit die Sitzung einen Benutzer enthält, wird bevorzugt gespeichert:

```text
username
```

alternativ:

```text
email
```

Ist kein Benutzerwert verfügbar, bleibt `exported_by` leer. Der Export wird trotzdem vollständig registriert.

## 10. Datenbankmigration

Neue Migration:

```text
database/migrations/20260728_1300_package_registry.migration.php
```

Ausführung:

```bash
php database/migrations/migrate.php migrate
```

## 11. Initialisierung

Der `PackageRegistry` erzeugt seine Tabelle zusätzlich mit `CREATE TABLE IF NOT EXISTS`.

Damit funktioniert der Paketmanager auch dann, wenn die Migration noch nicht manuell ausgeführt wurde. Für eine kontrollierte Installation bleibt die Ausführung über den Migrationsmanager dennoch der vorgesehene Weg.

## 12. Prüfsummenvergleich

Die Methode:

```php
verifyFile(int $id, string $content)
```

liefert:

```text
valid
expected_sha256
actual_sha256
record
```

Damit kann später ein Upload- oder Prüfmodul eine Paketdatei direkt gegen den registrierten Exportnachweis vergleichen.

## 13. Registerhistorie

Mehrfache Exporte derselben DataForm werden nicht überschrieben.

Jeder Export erhält:

```text
eine eigene Register-ID
einen eigenen Zeitstempel
eine eigene Datei-SHA-256
einen eigenen Optionsnachweis
```

Dadurch bleibt sichtbar, ob dieselbe DataForm zu verschiedenen Zeitpunkten mit unterschiedlichen Daten oder Optionen exportiert wurde.

## 14. Sicherheitsgrenze

Das Paketregister dokumentiert den Zustand innerhalb der jeweiligen easyDidak-Installation.

Es ist noch keine externe digitale Signatur oder unabhängige Zeitstempelstelle. Ein Datenbankadministrator könnte Registereinträge verändern.

Für einen extern überprüfbaren Herkunftsnachweis wären zusätzlich erforderlich:

- asymmetrische Paketsignatur,
- geschützter privater Schlüssel,
- öffentlicher Prüfschlüssel,
- gegebenenfalls externe Zeitstempelung.

## 15. Testfälle

### Normaler Export

Erwartung:

```text
Paket wird heruntergeladen
neuer Registereintrag entsteht
Datei-SHA-256 besitzt 64 Zeichen
Exportnachweis ist herunterladbar
```

### Wiederholter Export

Erwartung:

```text
zweiter Registereintrag
keine Überschreibung des ersten Eintrags
```

### Unterschiedliche Optionen

Erwartung:

```text
eigener Optionsnachweis
gegebenenfalls andere Datei-SHA-256
```

### Datei unverändert prüfen

Erwartung:

```text
verifyFile.valid = true
```

### Ein Zeichen der Paketdatei ändern

Erwartung:

```text
verifyFile.valid = false
actual_sha256 weicht von expected_sha256 ab
```

## 16. Einordnung

Damit ist Punkt 7 der Phase-12-Abschlussliste umgesetzt:

```text
SHA-256-Integrität als Paketregister und Exportnachweis ausbauen
```

Der nächste Schritt ist Punkt 8:

```text
Importvorschau, Konfliktprüfung und Installationsprotokoll
```
