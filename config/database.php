<?php
declare(strict_types=1);

use EasyDidak\Core\Config;

return [
    'host' => Config::env('DB_HOST', '127.0.0.1'),
    'port' => (int) Config::env('DB_PORT', 3306),
    'database' => Config::env('DB_DATABASE', 'easy_didak'),
    'username' => Config::env('DB_USERNAME', 'root'),
    'password' => Config::env('DB_PASSWORD', ''),
    'charset' => Config::env('DB_CHARSET', 'utf8mb4'),
    'connect_timeout' => (int) Config::env('DB_CONNECT_TIMEOUT', 5),
    'persistent' => filter_var(Config::env('DB_PERSISTENT', 'false'), FILTER_VALIDATE_BOOL),
    'buffered_queries' => filter_var(Config::env('DB_BUFFERED_QUERIES', 'true'), FILTER_VALIDATE_BOOL),
    'sql_mode' => Config::env('DB_SQL_MODE', 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'),
    'time_zone' => Config::env('DB_TIME_ZONE', '+00:00'),
    'transaction_retry' => (int) Config::env('DB_TRANSACTION_RETRY', 3),
    'transaction_timeout' => (int) Config::env('DB_TRANSACTION_TIMEOUT', 30),
    'savepoints' => filter_var(Config::env('DB_SAVEPOINTS', 'true'), FILTER_VALIDATE_BOOL),
    'result_max_rows' => (int) Config::env('DB_RESULT_MAX_ROWS', 10000),
    'result_max_columns' => (int) Config::env('DB_RESULT_MAX_COLUMNS', 256),
    'result_max_field_bytes' => (int) Config::env('DB_RESULT_MAX_FIELD_BYTES', 1048576),
    'result_max_total_bytes' => (int) Config::env('DB_RESULT_MAX_TOTAL_BYTES', 16777216),
];
