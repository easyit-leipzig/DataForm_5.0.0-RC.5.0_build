<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class RequestIdPolicy
{
    private static ?string $current = null;

    public static function initialize(): string
    {
        if (self::$current !== null) {
            return self::$current;
        }
        $bytes = max(8, min(32, (int) Config::get('security.request_id_bytes', 16)));
        self::$current = bin2hex(random_bytes($bytes));
        $_SERVER['EASYDIDAK_REQUEST_ID'] = self::$current;
        if (!headers_sent()) {
            header(self::headerName() . ': ' . self::$current, true);
        }
        return self::$current;
    }

    public static function current(): string
    {
        return self::$current ?? self::initialize();
    }

    public static function clientProvided(): ?string
    {
        $value = trim((string) ($_SERVER['HTTP_X_REQUEST_ID'] ?? ''));
        return preg_match('/^[A-Za-z0-9._-]{8,128}$/', $value) === 1 ? $value : null;
    }

    public static function headerName(): string
    {
        $name = trim((string) Config::get('security.request_id_header', 'X-Request-ID'));
        return preg_match('/^[A-Za-z0-9-]{1,64}$/', $name) === 1 ? $name : 'X-Request-ID';
    }
}
