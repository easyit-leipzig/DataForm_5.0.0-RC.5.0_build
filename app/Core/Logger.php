<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class Logger
{
    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    private static function write(string $level, string $message, array $context): void
    {
        $path = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($path)) {
            mkdir($path, 0775, true);
        }

        $entry = sprintf(
            "[%s] %s: %s %s%s",
            date('Y-m-d H:i:s'),
            $level,
            LogSafetyPolicy::message($message),
            $context ? json_encode(LogSafetyPolicy::context($context), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) : '',
            PHP_EOL
        );

        error_log($entry, 3, $path . '/app-' . date('Y-m-d') . '.log');
    }
}
