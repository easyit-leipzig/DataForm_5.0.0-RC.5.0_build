<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use InvalidArgumentException;

final class DatabaseResultPolicy
{
    /**
     * @param array<int,array<int|string,mixed>> $rows
     * @return array<int,array<int|string,int|float|string|bool|null>>
     */
    public static function normalize(
        array $rows,
        int $maxRows = 10000,
        int $maxColumns = 256,
        int $maxStringBytes = 1048576,
        int $maxTotalBytes = 16777216
    ): array {
        if ($maxRows < 1 || $maxRows > 1000000) {
            throw new InvalidArgumentException('Ungültige maximale Zeilenanzahl.');
        }
        if ($maxColumns < 1 || $maxColumns > 4096) {
            throw new InvalidArgumentException('Ungültige maximale Spaltenanzahl.');
        }
        if ($maxStringBytes < 1 || $maxStringBytes > 16777216) {
            throw new InvalidArgumentException('Ungültige maximale Feldgröße.');
        }
        if ($maxTotalBytes < 1 || $maxTotalBytes > 1073741824) {
            throw new InvalidArgumentException('Ungültige maximale Gesamtgröße.');
        }
        if (count($rows) > $maxRows) {
            throw new InvalidArgumentException('Datenbankergebnis enthält zu viele Zeilen.');
        }

        $normalized = [];
        $totalBytes = 0;
        $expectedKeys = null;

        foreach ($rows as $rowIndex => $row) {
            if (!is_int($rowIndex) || $rowIndex < 0) {
                throw new InvalidArgumentException('Ergebniszeilen müssen numerisch indiziert sein.');
            }
            if (count($row) > $maxColumns) {
                throw new InvalidArgumentException('Datenbankergebnis enthält zu viele Spalten.');
            }

            $keys = array_keys($row);
            if ($expectedKeys === null) {
                $expectedKeys = $keys;
            } elseif ($keys !== $expectedKeys) {
                throw new InvalidArgumentException('Datenbankergebnis besitzt inkonsistente Spaltenstrukturen.');
            }

            $seenNames = [];
            $normalizedRow = [];
            foreach ($row as $column => $value) {
                if (is_string($column)) {
                    if ($column === '' || strlen($column) > 128 || preg_match('/[\x00-\x1F\x7F]/', $column)) {
                        throw new InvalidArgumentException('Ungültiger Spaltenname im Datenbankergebnis.');
                    }
                    $folded = strtolower($column);
                    if (isset($seenNames[$folded])) {
                        throw new InvalidArgumentException('Doppelte Spaltennamen im Datenbankergebnis.');
                    }
                    $seenNames[$folded] = true;
                } elseif (!is_int($column) || $column < 0) {
                    throw new InvalidArgumentException('Ungültiger Spaltenindex im Datenbankergebnis.');
                }

                if (!is_null($value) && !is_scalar($value)) {
                    throw new InvalidArgumentException('Ergebniswerte müssen skalar oder NULL sein.');
                }
                if (is_string($value)) {
                    if (str_contains($value, "\0")) {
                        throw new InvalidArgumentException('NUL-Bytes in Datenbankergebnissen sind nicht erlaubt.');
                    }
                    $length = strlen($value);
                    if ($length > $maxStringBytes) {
                        throw new InvalidArgumentException('Datenbankfeld überschreitet die maximale Größe.');
                    }
                    $totalBytes += $length;
                } else {
                    $totalBytes += match (true) {
                        is_int($value), is_float($value) => 8,
                        is_bool($value) => 1,
                        default => 0,
                    };
                }
                if ($totalBytes > $maxTotalBytes) {
                    throw new InvalidArgumentException('Datenbankergebnis überschreitet die maximale Gesamtgröße.');
                }
                $normalizedRow[$column] = $value;
            }
            $normalized[] = $normalizedRow;
        }

        return $normalized;
    }
}
