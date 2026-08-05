<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class ContentEncodingPolicy
{
    /** @return array{valid:bool,reason:string,encodings:list<string>} */
    public static function inspect(?string $header = null): array
    {
        $header ??= trim((string)($_SERVER['HTTP_CONTENT_ENCODING'] ?? ''));
        if ($header === '') {
            return ['valid' => true, 'reason' => 'ok', 'encodings' => ['identity']];
        }
        if (strlen($header) > 256 || preg_match('/[\x00-\x1F\x7F]/', $header) === 1) {
            return ['valid' => false, 'reason' => 'content-encoding-malformed', 'encodings' => []];
        }
        $parts = array_map(static fn(string $v): string => strtolower(trim($v)), explode(',', $header));
        if ($parts === [] || in_array('', $parts, true)) {
            return ['valid' => false, 'reason' => 'content-encoding-malformed', 'encodings' => []];
        }
        if (count($parts) !== count(array_unique($parts))) {
            return ['valid' => false, 'reason' => 'content-encoding-duplicate', 'encodings' => $parts];
        }
        if (count($parts) > 1) {
            return ['valid' => false, 'reason' => 'content-encoding-stacked', 'encodings' => $parts];
        }
        foreach ($parts as $encoding) {
            if (preg_match('/^[a-z0-9][a-z0-9._-]*$/D', $encoding) !== 1) {
                return ['valid' => false, 'reason' => 'content-encoding-malformed', 'encodings' => $parts];
            }
            if (!in_array($encoding, self::allowedEncodings(), true)) {
                return ['valid' => false, 'reason' => 'content-encoding-not-allowed', 'encodings' => $parts];
            }
        }
        return ['valid' => true, 'reason' => 'ok', 'encodings' => $parts];
    }

    /** @return list<string> */
    public static function allowedEncodings(): array
    {
        $raw = (string)Config::get('security.request_allowed_content_encodings', 'identity');
        $out = [];
        foreach (explode(',', $raw) as $value) {
            $value = strtolower(trim($value));
            if ($value !== '' && preg_match('/^[a-z0-9][a-z0-9._-]*$/D', $value) === 1) {
                $out[] = $value;
            }
        }
        return array_values(array_unique($out ?: ['identity']));
    }

    public static function enforce(): void
    {
        $result = self::inspect();
        if ($result['valid']) return;
        if (!headers_sent()) {
            http_response_code(415);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
            header('Connection: close');
        }
        echo 'Content-Encoding wird nicht unterstützt.';
        exit;
    }
}
