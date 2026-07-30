# easyDidak – Importvorschau, Konfliktprüfung und Installationsprotokoll

## Ziel

RC.4.22.0 ergänzt den selbstinstallierenden easyDidak-Import um einen verpflichtenden Prüfschritt vor der Installation.

## Ablauf

```text
1. Datenbankverbindung herstellen
2. Paketmanifest und Integrität prüfen
3. Zielsystem analysieren
4. Konflikte und geplante Aktionen anzeigen
5. Installation ausdrücklich bestätigen
6. Ergebnis dauerhaft protokollieren
```

## Vorschau

Die Vorschau zeigt:

- vorhandene oder fehlende Tabellen,
- gleichnamige DataForms,
- abweichende Tabellenzuordnungen,
- abweichende Tabellenschemata,
- geplante Tabellenanlagen,
- geplante Datenimporte,
- Relationsinstallationen,
- Anzahl der Felder und Relationen.

## Konfliktarten

```text
blocking
replaceable
warning
```

`blocking` verhindert die Installation. `replaceable` kann durch die bereits vorhandene Ersetzungsoption behandelt werden. `warning` informiert über Abweichungen, ohne das vorhandene Schema automatisch zu verändern.

## Geplante Aktionen

```text
create
keep
replace_or_skip
blocked
insert_ignore
create_or_keep
```

## Installationsprotokoll

Neue Tabelle:

```text
dataform_package_installations
```

Gespeichert werden:

```text
package_id
package_type
package_version
manifest_schema_version
form_name
table_name
status
preview_json
result_json
error_message
installed_at
```

Erfolgreiche und fehlgeschlagene Installationen werden protokolliert. Nach erfolgreicher Installation zeigt der Installer die Installationsprotokoll-ID an.

## Migration

```text
database/migrations/20260728_1400_package_installation_log.migration.php
```

Ausführung:

```bash
php database/migrations/migrate.php migrate
```

## Sicherheit

Die Installation erfolgt erst, wenn:

- keine blockierenden Konflikte bestehen,
- die Vorschau ausgeführt wurde,
- `INSTALLIEREN` eingegeben wurde,
- Manifest-, Versions- und Integritätsprüfungen erfolgreich waren.

Vorhandene Tabellen mit abweichendem Schema werden nicht automatisch verändert.

## Test

1. Paket gegen leere Datenbank prüfen.
2. Vorschau muss Tabellen als `create` anzeigen.
3. Installation durchführen.
4. Protokoll-ID kontrollieren.
5. Dasselbe Paket erneut prüfen.
6. Vorhandene Tabellen müssen als `keep` erscheinen.
7. Gleichnamige DataForm muss als `replaceable` erscheinen.
8. DataForm gleichen Namens mit anderer Tabelle erzeugen.
9. Vorschau muss `blocking` melden.
10. Fehlgeschlagene Installation im Protokoll prüfen.

## Einordnung

Damit ist Punkt 8 umgesetzt:

```text
Importvorschau, Konfliktprüfung und Installationsprotokoll
```

Der nächste Schritt ist Punkt 9:

```text
Rollback- und Wiederherstellungsstrategie für Paketinstallationen
```
