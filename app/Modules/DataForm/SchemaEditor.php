<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use PDO;
use RuntimeException;
use Throwable;

final class SchemaEditor
{
    private const ALLOWED_TYPES = [
        'VARCHAR', 'TEXT', 'INT', 'BIGINT', 'DECIMAL',
        'DATE', 'DATETIME', 'TINYINT'
    ];

    public function __construct(private PDO $pdo) {}

    /**
     * @param list<array<string,mixed>> $fields
     */
    public function createTable(string $table, array $fields): void
    {
        $table = $this->identifier($table, 'Tabellenname');

        $manager = new TableManager($this->pdo);
        if ($manager->exists($table)) {
            throw new RuntimeException('Die Tabelle existiert bereits.');
        }

        $definitions = [
            '`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
        ];

        $seen = ['id' => true];

        foreach ($fields as $field) {
            $name = trim((string) ($field['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $name = $this->identifier($name, 'Feldname');
            if (isset($seen[$name])) {
                throw new RuntimeException("Das Feld {$name} wurde mehrfach angegeben.");
            }
            $seen[$name] = true;

            $type = strtoupper(trim((string) ($field['type'] ?? 'VARCHAR')));
            if (!in_array($type, self::ALLOWED_TYPES, true)) {
                throw new RuntimeException("Der Datentyp {$type} ist nicht erlaubt.");
            }

            $nullable = !empty($field['nullable']);
            $length = trim((string) ($field['length'] ?? ''));
            $sqlType = $this->sqlType($type, $length);
            $definition = $this->quoteIdentifier($name) . ' ' . $sqlType;
            $definition .= $nullable ? ' NULL' : ' NOT NULL';

            if ($nullable) {
                $definition .= ' DEFAULT NULL';
            } elseif ($type === 'TINYINT') {
                $definition .= ' DEFAULT 0';
            }

            $definitions[] = $definition;
        }

        $definitions[] = 'PRIMARY KEY (`id`)';

        $sql = 'CREATE TABLE ' . $this->quoteIdentifier($table)
             . " (\n  " . implode(",\n  ", $definitions) . "\n)"
             . ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        try {
            /*
             * DDL-Anweisungen wie CREATE TABLE führen unter MySQL/MariaDB
             * einen impliziten COMMIT aus. Deshalb darf dieser Befehl nicht
             * mit beginTransaction()/commit() gekapselt werden.
             */
            $this->pdo->exec($sql);
        } catch (Throwable $e) {
            throw new RuntimeException(
                'Die Tabelle konnte nicht angelegt werden: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /** @param array<string,mixed> $field */
    public function addField(string $table, array $field): void
    {
        $table = $this->identifier($table, 'Tabellenname');
        (new SchemaReader($this->pdo))->assertTableExists($table);

        $name = $this->identifier(trim((string)($field['name'] ?? '')), 'Feldname');
        if ($name === 'id') {
            throw new RuntimeException('Das Primärschlüsselfeld id kann nicht erneut angelegt werden.');
        }

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column"
        );
        $stmt->execute(['table' => $table, 'column' => $name]);
        if ((int)$stmt->fetchColumn() > 0) {
            throw new RuntimeException('Das Feld existiert bereits.');
        }

        $type = strtoupper(trim((string)($field['type'] ?? 'VARCHAR')));
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            throw new RuntimeException("Der Datentyp {$type} ist nicht erlaubt.");
        }

        $length = trim((string)($field['length'] ?? ''));
        $nullable = !empty($field['nullable']);
        $default = trim((string)($field['default'] ?? ''));
        $after = trim((string)($field['after'] ?? ''));

        $definition = $this->quoteIdentifier($name) . ' ' . $this->sqlType($type, $length);
        $definition .= $nullable ? ' NULL' : ' NOT NULL';
        $definition .= $this->defaultClause($type, $nullable, $default);

        if ($after !== '') {
            $after = $this->identifier($after, 'Positionsfeld');
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column"
            );
            $stmt->execute(['table' => $table, 'column' => $after]);
            if ((int)$stmt->fetchColumn() !== 1) {
                throw new RuntimeException('Das gewählte Positionsfeld existiert nicht.');
            }
            $definition .= ' AFTER ' . $this->quoteIdentifier($after);
        }

        $sql = 'ALTER TABLE ' . $this->quoteIdentifier($table) . ' ADD COLUMN ' . $definition;
        try {
            $this->pdo->exec($sql);
        } catch (Throwable $e) {
            throw new RuntimeException('Das Feld konnte nicht ergänzt werden: ' . $e->getMessage(), 0, $e);
        }
    }


    /** @param array<string,mixed> $field */
    public function modifyField(string $table, string $originalName, array $field): void
    {
        $table = $this->identifier($table, 'Tabellenname');
        $originalName = $this->identifier($originalName, 'Bisheriger Feldname');
        $reader = new SchemaReader($this->pdo);
        $reader->assertTableExists($table);
        $current = $reader->column($table, $originalName);

        if ($originalName === 'id' || (string)($current['COLUMN_KEY'] ?? '') === 'PRI') {
            throw new RuntimeException('Primärschlüsselfelder können in dieser Phase nicht bearbeitet werden.');
        }

        $newName = $this->identifier(trim((string)($field['name'] ?? '')), 'Feldname');
        if ($newName !== $originalName) {
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column"
            );
            $stmt->execute(['table'=>$table,'column'=>$newName]);
            if ((int)$stmt->fetchColumn() > 0) {
                throw new RuntimeException('Ein Feld mit dem neuen Namen existiert bereits.');
            }
        }

        $type = strtoupper(trim((string)($field['type'] ?? 'VARCHAR')));
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            throw new RuntimeException("Der Datentyp {$type} ist nicht erlaubt.");
        }

        $length = trim((string)($field['length'] ?? ''));
        $nullable = !empty($field['nullable']);
        $default = trim((string)($field['default'] ?? ''));
        $position = trim((string)($field['position'] ?? ''));

        $definition = $this->quoteIdentifier($newName).' '.$this->sqlType($type,$length);
        $definition .= $nullable ? ' NULL' : ' NOT NULL';
        $definition .= $this->defaultClause($type,$nullable,$default);

        if ($position === '__FIRST__') {
            $definition .= ' FIRST';
        } elseif ($position !== '') {
            $position = $this->identifier($position,'Positionsfeld');
            if ($position === $originalName || $position === $newName) {
                throw new RuntimeException('Ein Feld kann nicht hinter sich selbst positioniert werden.');
            }
            $reader->column($table,$position);
            $definition .= ' AFTER '.$this->quoteIdentifier($position);
        }

        $sql = 'ALTER TABLE '.$this->quoteIdentifier($table)
             .' CHANGE COLUMN '.$this->quoteIdentifier($originalName).' '.$definition;
        try {
            $this->pdo->exec($sql);
        } catch (Throwable $e) {
            throw new RuntimeException('Das Feld konnte nicht geändert werden: '.$e->getMessage(),0,$e);
        }
    }

    public function dropField(string $table, string $field): void
    {
        $table = $this->identifier($table, 'Tabellenname');
        $field = $this->identifier($field, 'Feldname');

        $reader = new SchemaReader($this->pdo);
        $reader->assertTableExists($table);
        $column = $reader->column($table, $field);

        if ($field === 'id' || (string)($column['COLUMN_KEY'] ?? '') === 'PRI') {
            throw new RuntimeException('Das Primärschlüsselfeld kann nicht gelöscht werden.');
        }

        if ((string)($column['COLUMN_KEY'] ?? '') !== '') {
            throw new RuntimeException(
                'Das Feld ist Bestandteil eines Indexes. Indexierte Felder werden erst in einer späteren Phase gelöscht.'
            );
        }

        $columns = $reader->columns($table);
        if (count($columns) <= 1) {
            throw new RuntimeException('Die letzte Spalte einer Tabelle kann nicht gelöscht werden.');
        }

        $sql = 'ALTER TABLE ' . $this->quoteIdentifier($table)
             . ' DROP COLUMN ' . $this->quoteIdentifier($field);

        try {
            $this->pdo->exec($sql);
        } catch (Throwable $e) {
            throw new RuntimeException(
                'Das Feld konnte nicht gelöscht werden: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    private function defaultClause(string $type, bool $nullable, string $default): string
    {
        if ($default === '') {
            if ($nullable) return ' DEFAULT NULL';
            if ($type === 'TINYINT') return ' DEFAULT 0';
            return '';
        }
        if ($type === 'TEXT') {
            throw new RuntimeException('Für TEXT-Felder wird in dieser Phase kein Standardwert unterstützt.');
        }
        if (in_array($type, ['INT','BIGINT','TINYINT','DECIMAL'], true)) {
            if (!is_numeric($default)) throw new RuntimeException('Der Standardwert muss numerisch sein.');
            return ' DEFAULT ' . $default;
        }
        if ($type === 'DATETIME' && strtoupper($default) === 'CURRENT_TIMESTAMP') {
            return ' DEFAULT CURRENT_TIMESTAMP';
        }
        return ' DEFAULT ' . $this->pdo->quote($default);
    }

    private function sqlType(string $type, string $length): string
    {
        return match ($type) {
            'VARCHAR' => 'VARCHAR(' . $this->boundedLength($length, 255, 1, 1000) . ')',
            'DECIMAL' => 'DECIMAL(' . $this->decimalLength($length) . ')',
            'INT', 'BIGINT', 'TEXT', 'DATE', 'DATETIME', 'TINYINT' => $type,
            default => throw new RuntimeException('Nicht unterstützter Datentyp.'),
        };
    }

    private function boundedLength(string $value, int $default, int $min, int $max): int
    {
        if ($value === '') {
            return $default;
        }
        if (!ctype_digit($value)) {
            throw new RuntimeException('Die Feldlänge muss eine ganze Zahl sein.');
        }
        $number = (int) $value;
        if ($number < $min || $number > $max) {
            throw new RuntimeException("Die Feldlänge muss zwischen {$min} und {$max} liegen.");
        }
        return $number;
    }

    private function decimalLength(string $value): string
    {
        if ($value === '') {
            return '10,2';
        }
        if (!preg_match('/^([1-9]|[1-5][0-9]|6[0-5]),([0-9]|[1-2][0-9]|30)$/', $value, $m)) {
            throw new RuntimeException('DECIMAL erwartet Präzision und Nachkommastellen, beispielsweise 10,2.');
        }
        if ((int) $m[2] > (int) $m[1]) {
            throw new RuntimeException('Die Nachkommastellen dürfen die Gesamtpräzision nicht überschreiten.');
        }
        return $value;
    }

    private function identifier(string $value, string $label): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $value)) {
            throw new RuntimeException(
                "{$label} ist ungültig. Erlaubt sind Buchstaben, Zahlen und Unterstriche; "
                . 'das erste Zeichen muss ein Buchstabe oder Unterstrich sein.'
            );
        }
        return $value;
    }

    private function quoteIdentifier(string $value): string
    {
        return '`' . str_replace('`', '``', $value) . '`';
    }
}
