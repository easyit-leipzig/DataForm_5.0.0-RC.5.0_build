<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use InvalidArgumentException;
use PDO;

final class DatabaseConnectionPolicy
{
    private const CHARSETS = ['utf8mb4'];
    private const SQL_MODES = [
        'STRICT_TRANS_TABLES',
        'ERROR_FOR_DIVISION_BY_ZERO',
        'NO_ENGINE_SUBSTITUTION',
    ];

    public static function settings(array $config): array
    {
        $host = trim((string)($config['host'] ?? '127.0.0.1'));
        $port = (int)($config['port'] ?? 3306);
        $database = trim((string)($config['database'] ?? ''));
        $charset = strtolower(trim((string)($config['charset'] ?? 'utf8mb4')));
        $connectTimeout = self::boundedInt($config['connect_timeout'] ?? 5, 1, 60, 'DB_CONNECT_TIMEOUT');
        $persistent = (bool)($config['persistent'] ?? false);
        $buffered = (bool)($config['buffered_queries'] ?? true);
        $sqlMode = self::normalizeSqlMode((string)($config['sql_mode'] ?? implode(',', self::SQL_MODES)));
        $timeZone = self::normalizeTimeZone((string)($config['time_zone'] ?? '+00:00'));

        if ($host === '' || strlen($host) > 255 || preg_match('/[\x00-\x20\x7f]/', $host)) {
            throw new InvalidArgumentException('Ungültiger Datenbankhost.');
        }
        if ($port < 1 || $port > 65535) {
            throw new InvalidArgumentException('Ungültiger Datenbankport.');
        }
        if (!preg_match('/^[A-Za-z0-9_$-]{1,64}$/', $database)) {
            throw new InvalidArgumentException('Ungültiger Datenbankname.');
        }
        if (!in_array($charset, self::CHARSETS, true)) {
            throw new InvalidArgumentException('Nicht freigegebener Datenbankzeichensatz.');
        }

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $database, $charset);
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_TIMEOUT => $connectTimeout,
            PDO::ATTR_PERSISTENT => $persistent,
        ];
        if (defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) {
            $options[PDO::MYSQL_ATTR_USE_BUFFERED_QUERY] = $buffered;
        }
        if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
            $modeLiteral = str_replace("'", "''", $sqlMode);
            $tzLiteral = str_replace("'", "''", $timeZone);
            $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET SESSION sql_mode='{$modeLiteral}', time_zone='{$tzLiteral}'";
        }

        return compact('dsn', 'options', 'sqlMode', 'timeZone', 'connectTimeout');
    }

    private static function boundedInt(mixed $value, int $min, int $max, string $name): int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT);
        if ($number === false || $number < $min || $number > $max) {
            throw new InvalidArgumentException("Ungültiger Wert für {$name}.");
        }
        return $number;
    }

    private static function normalizeSqlMode(string $value): string
    {
        $modes = array_values(array_unique(array_filter(array_map(
            static fn(string $mode): string => strtoupper(trim($mode)),
            explode(',', $value)
        ))));
        if ($modes === [] || count($modes) > 16) {
            throw new InvalidArgumentException('Ungültiger SQL-Modus.');
        }
        foreach ($modes as $mode) {
            if (!preg_match('/^[A-Z0-9_]{1,64}$/', $mode)) {
                throw new InvalidArgumentException('Ungültiger SQL-Modus.');
            }
        }
        foreach (self::SQL_MODES as $required) {
            if (!in_array($required, $modes, true)) {
                $modes[] = $required;
            }
        }
        return implode(',', $modes);
    }

    private static function normalizeTimeZone(string $value): string
    {
        $value = trim($value);
        if ($value === 'SYSTEM' || $value === 'UTC') {
            return $value === 'UTC' ? '+00:00' : 'SYSTEM';
        }
        if (!preg_match('/^[+-](?:0\d|1[0-4]):[0-5]\d$/', $value)) {
            throw new InvalidArgumentException('Ungültige Datenbankzeitzone.');
        }
        return $value;
    }
}
