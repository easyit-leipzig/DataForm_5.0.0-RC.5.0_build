<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class LogSafetyPolicy
{
    private const MAX_MESSAGE_LENGTH = 2000;
    private const MAX_STRING_LENGTH = 4000;
    private const MAX_DEPTH = 6;

    public static function message(string $message): string
    {
        $message = self::singleLine($message);
        return self::truncate($message, self::MAX_MESSAGE_LENGTH);
    }

    public static function context(array $context): array
    {
        $redacted = ErrorDisclosurePolicy::redact($context);
        return self::normalizeArray($redacted, 0);
    }

    private static function normalizeArray(array $values, int $depth): array
    {
        if ($depth >= self::MAX_DEPTH) {
            return ['_truncated' => '[MAX_DEPTH_REACHED]'];
        }

        $out = [];
        foreach ($values as $key => $value) {
            $safeKey = self::truncate(self::singleLine((string) $key), 128);
            if (is_array($value)) {
                $out[$safeKey] = self::normalizeArray($value, $depth + 1);
            } elseif (is_string($value)) {
                $out[$safeKey] = self::truncate(self::singleLine($value), self::MAX_STRING_LENGTH);
            } elseif (is_scalar($value) || $value === null) {
                $out[$safeKey] = $value;
            } elseif ($value instanceof \Stringable) {
                $out[$safeKey] = self::truncate(self::singleLine((string) $value), self::MAX_STRING_LENGTH);
            } else {
                $out[$safeKey] = '[' . get_debug_type($value) . ']';
            }
        }
        return $out;
    }

    private static function singleLine(string $value): string
    {
        $value = str_replace(["\r", "\n", "\0"], ['\\r', '\\n', ''], $value);
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    }

    private static function truncate(string $value, int $max): string
    {
        if (strlen($value) <= $max) {
            return $value;
        }
        return substr($value, 0, $max - 14) . '[TRUNCATED]';
    }
}
