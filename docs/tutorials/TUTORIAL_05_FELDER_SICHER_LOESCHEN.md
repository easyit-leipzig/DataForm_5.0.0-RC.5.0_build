# easyDidak – Phase 5
## Felder mit dem DataForm-Modul sicher löschen

## 1. Ziel

Nach dem Anlegen, Anzeigen, Ergänzen und Bearbeiten von Tabellenfeldern wird die grundlegende Feldverwaltung um das Löschen erweitert. Da beim Löschen einer Spalte sämtliche darin gespeicherten Werte verloren gehen, wird die Funktion bewusst mehrstufig umgesetzt.

```text
Tabellenstruktur
→ Löschen auswählen
→ Warn- und Bestätigungsseite
→ Feldnamen eingeben
→ CSRF-Prüfung
→ DataForm / SchemaEditor
→ ALTER TABLE ... DROP COLUMN
```

## 2. Neue Routen

```php
$router->get('/admin/tables/delete-field', [TableController::class, 'deleteField']);
$router->post('/admin/tables/destroy-field', [TableController::class, 'destroyField']);
```

Die erste Route zeigt ausschließlich die Bestätigungsseite. Die eigentliche Schemaänderung wird nur über eine POST-Anfrage ausgeführt.

## 3. Schutzmechanismen

Phase 5 schützt folgende Felder:

- `id`,
- Primärschlüsselfelder,
- Felder, die Bestandteil eines Indexes sind.

Indexierte Felder werden erst dann löschbar, wenn die spätere Indexverwaltung den zugehörigen Index kontrolliert entfernen kann.

Zusätzlich muss der Anwender den vollständigen Feldnamen erneut eingeben. Erst wenn dieser exakt mit dem zu löschenden Feld übereinstimmt, wird der Löschvorgang ausgeführt.

## 4. DataForm-Erweiterung

Der `SchemaEditor` erhält:

```php
public function dropField(string $table, string $field): void
```

Nach der Prüfung wird folgende DDL-Anweisung erzeugt:

```sql
ALTER TABLE `subjects`
DROP COLUMN `description`;
```

Da MySQL und MariaDB DDL-Befehle implizit bestätigen können, wird auch dieser Befehl nicht in eine PDO-Transaktion eingeschlossen.

## 5. Bedienung

1. Tabellenverwaltung öffnen:

```text
http://localhost/easy_didak/admin/tables
```

2. Eine Tabelle auswählen.
3. Bei einem nicht geschützten, nicht indexierten Feld auf `Löschen` klicken.
4. Warnhinweis prüfen.
5. Den Feldnamen exakt eingeben.
6. `Feld endgültig löschen` auswählen.

## 6. Prüfergebnis

Nach erfolgreichem Löschen wird zur Tabellenstruktur zurückgeleitet. Das Feld darf dort nicht mehr erscheinen. Auch in phpMyAdmin muss die Spalte aus der Struktur entfernt sein.

## 7. Grenzen dieser Phase

Noch nicht umgesetzt:

- Löschen indexierter Felder,
- Indexverwaltung,
- Löschen vollständiger Tabellen,
- Sicherungs- oder Wiederherstellungsfunktion,
- Analyse von Abhängigkeiten in Anwendungsformularen.

Diese Begrenzung ist beabsichtigt. Die Löschfunktion darf erst erweitert werden, wenn abhängige Strukturen kontrolliert behandelt werden können.
