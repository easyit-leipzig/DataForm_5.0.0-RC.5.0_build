<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class ExpectHeaderPolicy
{
    /** @return array{valid:bool,reason:string,expectations:list<string>} */
    public static function inspect(?array $server = null): array
    {
        $server ??= $_SERVER;
        $raw = trim((string)($server['HTTP_EXPECT'] ?? ''));
        if ($raw === '') {
            return ['valid' => true, 'reason' => 'absent', 'expectations' => []];
        }

        $enabled = filter_var(Config::get('security.expect_header_enabled', true), FILTER_VALIDATE_BOOL);
        if (!$enabled) {
            return ['valid' => false, 'reason' => 'disabled', 'expectations' => []];
        }

        $maxBytes = max(16, min(1024, (int)Config::get('security.expect_header_max_bytes', 128)));
        if (strlen($raw) > $maxBytes) {
            return ['valid' => false, 'reason' => 'header-too-large', 'expectations' => []];
        }
        if (preg_match('/[\x00-\x1F\x7F\r\n]/', $raw) === 1) {
            return ['valid' => false, 'reason' => 'control-character', 'expectations' => []];
        }

        $parts = array_map(static fn(string $v): string => strtolower(trim($v)), explode(',', $raw));
        if ($parts === [] || in_array('', $parts, true)) {
            return ['valid' => false, 'reason' => 'invalid-syntax', 'expectations' => []];
        }
        if (count($parts) !== count(array_unique($parts))) {
            return ['valid' => false, 'reason' => 'duplicate-expectation', 'expectations' => $parts];
        }

        $allowed = array_values(array_filter(array_map(
            static fn(string $v): string => strtolower(trim($v)),
            explode(',', (string)Config::get('security.expect_header_allowed', '100-continue'))
        )));
        foreach ($parts as $part) {
            if (preg_match('/^[a-z0-9!#$%&\'*+.^_`|~-]+$/', $part) !== 1) {
                return ['valid' => false, 'reason' => 'invalid-token', 'expectations' => $parts];
            }
            if (!in_array($part, $allowed, true)) {
                return ['valid' => false, 'reason' => 'unsupported-expectation', 'expectations' => $parts];
            }
        }

        $method = strtoupper((string)($server['REQUEST_METHOD'] ?? 'GET'));
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return ['valid' => false, 'reason' => 'unexpected-for-method', 'expectations' => $parts];
        }

        $contentLength = trim((string)($server['CONTENT_LENGTH'] ?? $server['HTTP_CONTENT_LENGTH'] ?? ''));
        if ($contentLength === '' || preg_match('/^[0-9]+$/', $contentLength) !== 1) {
            return ['valid' => false, 'reason' => 'content-length-required', 'expectations' => $parts];
        }
        $length = (int)$contentLength;
        if ($length <= 0) {
            return ['valid' => false, 'reason' => 'body-required', 'expectations' => $parts];
        }
        $maxBody = max(0, (int)Config::get('security.request_max_body_bytes', 10485760));
        if ($maxBody > 0 && $length > $maxBody) {
            return ['valid' => false, 'reason' => 'body-too-large', 'expectations' => $parts];
        }

        return ['valid' => true, 'reason' => 'ok', 'expectations' => $parts];
    }

    public static function enforce(): void
    {
        $result = self::inspect();
        if ($result['valid']) {
            return;
        }
        if (!headers_sent()) {
            http_response_code(417);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
            header('Connection: close');
        }
        echo 'Nicht unterstützte HTTP-Erwartung.';
        exit;
    }
}
