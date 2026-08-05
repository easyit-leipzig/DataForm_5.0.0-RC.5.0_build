<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}
    private function __clone() {}

    public static function connection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $host = (string) Config::get('database.host', '127.0.0.1');
        $port = (int) Config::get('database.port', 3306);
        $name = (string) Config::get('database.database', 'easy_didak');
        $charset = (string) Config::get('database.charset', 'utf8mb4');
        $username = (string) Config::get('database.username', 'root');
        $password = (string) Config::get('database.password', '');

        $policy = DatabaseConnectionPolicy::settings([
            'host' => $host,
            'port' => $port,
            'database' => $name,
            'charset' => $charset,
            'connect_timeout' => Config::get('database.connect_timeout', 5),
            'persistent' => Config::get('database.persistent', false),
            'buffered_queries' => Config::get('database.buffered_queries', true),
            'sql_mode' => Config::get('database.sql_mode', 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'),
            'time_zone' => Config::get('database.time_zone', '+00:00'),
        ]);

        try {
            self::$instance = new PDO($policy['dsn'], $username, $password, $policy['options']);
        } catch (PDOException $e) {
            Logger::error('Datenbankverbindung fehlgeschlagen', ['exception' => $e->getMessage()]);
            throw new RuntimeException('Die Datenbankverbindung konnte nicht hergestellt werden.');
        }

        return self::$instance;
    }
}
