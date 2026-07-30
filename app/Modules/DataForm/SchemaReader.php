<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use PDO;
use RuntimeException;

final class SchemaReader
{
    public function __construct(private PDO $pdo) {}

    /** @return list<array<string,mixed>> */
    public function columns(string $table): array
    {
        $this->assertTableExists($table);
        $stmt = $this->pdo->prepare(
            "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT,
                    COLUMN_KEY, EXTRA, COLUMN_COMMENT, ORDINAL_POSITION
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table
             ORDER BY ORDINAL_POSITION"
        );
        $stmt->execute(['table' => $table]);
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed> */
    public function column(string $table, string $column): array
    {
        $this->assertTableExists($table);
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $column)) {
            throw new RuntimeException('Ungültiger Feldname.');
        }
        $stmt = $this->pdo->prepare(
            "SELECT COLUMN_NAME, DATA_TYPE, COLUMN_TYPE, CHARACTER_MAXIMUM_LENGTH,
                    NUMERIC_PRECISION, NUMERIC_SCALE, IS_NULLABLE, COLUMN_DEFAULT,
                    COLUMN_KEY, EXTRA, COLUMN_COMMENT, ORDINAL_POSITION
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column"
        );
        $stmt->execute(['table' => $table, 'column' => $column]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            throw new RuntimeException('Das ausgewählte Feld wurde nicht gefunden.');
        }
        return $row;
    }

    /** @return array<string,mixed> */
    public function primaryKey(string $table): array
    {
        $this->assertTableExists($table);
        $stmt = $this->pdo->prepare(
            "SELECT COLUMN_NAME, COLUMN_TYPE, EXTRA
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = :table
               AND COLUMN_KEY = 'PRI'
             ORDER BY ORDINAL_POSITION"
        );
        $stmt->execute(['table' => $table]);
        $keys = $stmt->fetchAll();

        if (count($keys) !== 1) {
            throw new RuntimeException(
                'Die Datensatzverwaltung benötigt genau einen Primärschlüssel.'
            );
        }

        return $keys[0];
    }

    public function assertTableExists(string $table): void
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $table)) {
            throw new RuntimeException('Ungültiger Tabellenname.');
        }
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table"
        );
        $stmt->execute(['table' => $table]);
        if ((int)$stmt->fetchColumn() !== 1) {
            throw new RuntimeException('Die ausgewählte Tabelle wurde nicht gefunden.');
        }
    }
}
