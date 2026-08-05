<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class RequestQueryPolicy
{
    public static function isValid(?string $query = null): bool
    {
        $query ??= (string)($_SERVER['QUERY_STRING'] ?? '');
        if ($query === '') {
            return true;
        }
        if (strlen($query) > self::maxLength()) {
            return false;
        }
        if (preg_match('/[\x00-\x1f\x7f]/', $query) === 1) {
            return false;
        }
        if (preg_match('/%(?![0-9A-Fa-f]{2})/', $query) === 1) {
            return false;
        }

        $parts = explode('&', $query);
        if (count($parts) > self::maxParameters()) {
            return false;
        }

        $seenScalarKeys = [];
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            [$rawKey, $rawValue] = array_pad(explode('=', $part, 2), 2, '');
            $key = rawurldecode(str_replace('+', ' ', $rawKey));
            $value = rawurldecode(str_replace('+', ' ', $rawValue));
            if ($key === '' || strlen($key) > self::maxKeyLength() || strlen($value) > self::maxValueLength()) {
                return false;
            }
            if (preg_match('/[\x00-\x1f\x7f]/', $key . $value) === 1) {
                return false;
            }
            if (substr_count($key, '[') > self::maxNesting() || substr_count($key, ']') > self::maxNesting()) {
                return false;
            }
            if (substr_count($key, '[') !== substr_count($key, ']')) {
                return false;
            }
            $isArrayKey = str_ends_with($key, '[]');
            if (!$isArrayKey) {
                if (isset($seenScalarKeys[$key])) {
                    return false;
                }
                $seenScalarKeys[$key] = true;
            }
        }
        return true;
    }

    public static function maxLength(): int
    {
        return max(256, min(8192, (int)Config::get('security.request_query_max_length', 2048)));
    }

    public static function maxParameters(): int
    {
        return max(1, min(1000, (int)Config::get('security.request_query_max_parameters', 100)));
    }

    public static function maxKeyLength(): int
    {
        return max(16, min(512, (int)Config::get('security.request_query_max_key_length', 128)));
    }

    public static function maxValueLength(): int
    {
        return max(64, min(65536, (int)Config::get('security.request_query_max_value_length', 4096)));
    }

    public static function maxNesting(): int
    {
        return max(0, min(16, (int)Config::get('security.request_query_max_nesting', 4)));
    }

    public static function enforce(): void
    {
        if (self::isValid()) {
            return;
        }
        if (!headers_sent()) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
        }
        echo 'Ungültige Anfrageparameter.';
        exit;
    }
}
