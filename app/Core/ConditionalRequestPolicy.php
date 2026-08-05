<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class ConditionalRequestPolicy
{
    /** @return array{valid:bool,reason:string} */
    public static function inspect(?array $server = null): array
    {
        $server ??= $_SERVER;
        $enabled = filter_var(Config::get('security.conditional_request_enabled', true), FILTER_VALIDATE_BOOL);
        if (!$enabled) {
            return ['valid' => true, 'reason' => 'disabled'];
        }

        $maxBytes = max(64, min(8192, (int)Config::get('security.conditional_request_max_bytes', 2048)));
        $headers = [
            'HTTP_IF_MATCH' => 'etag',
            'HTTP_IF_NONE_MATCH' => 'etag',
            'HTTP_IF_MODIFIED_SINCE' => 'date',
            'HTTP_IF_UNMODIFIED_SINCE' => 'date',
            'HTTP_IF_RANGE' => 'either',
        ];

        $present = [];
        foreach ($headers as $key => $type) {
            if (!array_key_exists($key, $server) || trim((string)$server[$key]) === '') {
                continue;
            }
            $value = trim((string)$server[$key]);
            if (strlen($value) > $maxBytes) {
                return ['valid' => false, 'reason' => 'header-too-large'];
            }
            if (preg_match('/[\x00-\x1F\x7F\r\n]/', $value) === 1) {
                return ['valid' => false, 'reason' => 'control-character'];
            }
            if ($type === 'etag' && !self::validEtagList($value)) {
                return ['valid' => false, 'reason' => 'invalid-etag'];
            }
            if ($type === 'date' && strtotime($value) === false) {
                return ['valid' => false, 'reason' => 'invalid-date'];
            }
            if ($type === 'either' && !self::validSingleEtag($value) && strtotime($value) === false) {
                return ['valid' => false, 'reason' => 'invalid-if-range'];
            }
            $present[$key] = true;
        }

        if (isset($present['HTTP_IF_MATCH'], $present['HTTP_IF_NONE_MATCH'])) {
            return ['valid' => false, 'reason' => 'conflicting-etag-conditions'];
        }
        if (isset($present['HTTP_IF_MODIFIED_SINCE'], $present['HTTP_IF_UNMODIFIED_SINCE'])) {
            return ['valid' => false, 'reason' => 'conflicting-date-conditions'];
        }

        $method = strtoupper((string)($server['REQUEST_METHOD'] ?? 'GET'));
        if (isset($present['HTTP_IF_MODIFIED_SINCE']) && !in_array($method, ['GET', 'HEAD'], true)) {
            return ['valid' => false, 'reason' => 'if-modified-since-method'];
        }
        if (isset($present['HTTP_IF_RANGE']) && !isset($server['HTTP_RANGE'])) {
            return ['valid' => false, 'reason' => 'if-range-without-range'];
        }

        return ['valid' => true, 'reason' => $present === [] ? 'absent' : 'ok'];
    }

    private static function validEtagList(string $value): bool
    {
        if ($value === '*') {
            return true;
        }
        $parts = array_map('trim', explode(',', $value));
        if ($parts === [] || count($parts) > 32) {
            return false;
        }
        foreach ($parts as $part) {
            if (!self::validSingleEtag($part)) {
                return false;
            }
        }
        return true;
    }

    private static function validSingleEtag(string $value): bool
    {
        return preg_match('/^(?:W\/)?"[\x21\x23-\x7E\x80-\xFF]*"$/', $value) === 1;
    }

    public static function enforce(): void
    {
        $result = self::inspect();
        if ($result['valid']) {
            return;
        }
        foreach (['HTTP_IF_MATCH','HTTP_IF_NONE_MATCH','HTTP_IF_MODIFIED_SINCE','HTTP_IF_UNMODIFIED_SINCE','HTTP_IF_RANGE'] as $key) {
            unset($_SERVER[$key]);
        }
        if (!headers_sent()) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
            header('Connection: close');
        }
        echo 'Ungültige bedingte HTTP-Anfrage.';
        exit;
    }
}
