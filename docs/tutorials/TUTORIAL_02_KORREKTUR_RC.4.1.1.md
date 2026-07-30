# easyDidak – Korrektur RC.4.1.1

## Fehlerbild

Beim Anlegen einer Tabelle erschien:

```text
Die Tabelle konnte nicht angelegt werden:
There is no active transaction
```

## Ursache

Das DataForm-Modul hatte `CREATE TABLE` in eine PDO-Transaktion eingeschlossen:

```php
$this->pdo->beginTransaction();
$this->pdo->exec($sql);
$this->pdo->commit();
```

MySQL und MariaDB führen bei DDL-Anweisungen wie `CREATE TABLE` einen impliziten Commit aus. Dadurch war die PDO-Transaktion nach der Tabellenerstellung bereits beendet. Der anschließende Aufruf von `commit()` erzeugte deshalb die Meldung `There is no active transaction`.

## Korrektur

DDL-Anweisungen werden nicht mehr in `beginTransaction()` und `commit()` gekapselt:

```php
try {
    $this->pdo->exec($sql);
} catch (Throwable $e) {
    throw new RuntimeException(
        'Die Tabelle konnte nicht angelegt werden: ' . $e->getMessage(),
        0,
        $e
    );
}
```

## Betroffene Datei

```text
app/Modules/DataForm/SchemaEditor.php
```

## Installation

Die korrigierte Datei kann einzeln ersetzt werden. Alternativ wird der vollständige Projektordner aus RC.4.1.1 verwendet.

## Test

1. `http://localhost/easy_didak/admin/tables` öffnen.
2. `Neue Tabelle anlegen` auswählen.
3. Beispielsweise `subjects` anlegen.
4. Nach dem Absenden muss die Tabellenübersicht erscheinen.
5. Die Tabelle muss in phpMyAdmin unter `easy_didak` sichtbar sein.

## Technischer Hinweis

Transaktionen bleiben für `INSERT`, `UPDATE` und `DELETE` sinnvoll. Für `CREATE TABLE`, `ALTER TABLE` und `DROP TABLE` werden sie in diesem Modul nicht eingesetzt.
