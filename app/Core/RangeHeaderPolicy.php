<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class RangeHeaderPolicy
{
    /** @return array{valid:bool,reason:string,ranges:list<string>} */
    public static function inspect(?array $server = null): array
    {
        $server ??= $_SERVER;
        $raw = trim((string)($server['HTTP_RANGE'] ?? ''));
        if ($raw === '') {
            return ['valid' => true, 'reason' => 'absent', 'ranges' => []];
        }

        $enabled = filter_var(Config::get('security.range_header_enabled', true), FILTER_VALIDATE_BOOL);
        if (!$enabled) {
            return ['valid' => false, 'reason' => 'disabled', 'ranges' => []];
        }

        $maxBytes = max(32, min(4096, (int)Config::get('security.range_header_max_bytes', 256)));
        if (strlen($raw) > $maxBytes) {
            return ['valid' => false, 'reason' => 'header-too-large', 'ranges' => []];
        }
        if (preg_match('/[\x00-\x1F\x7F\r\n]/', $raw) === 1) {
            return ['valid' => false, 'reason' => 'control-character', 'ranges' => []];
        }

        $method = strtoupper((string)($server['REQUEST_METHOD'] ?? 'GET'));
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            return ['valid' => false, 'reason' => 'unexpected-for-method', 'ranges' => []];
        }

        if (preg_match('/^bytes=(.+)$/i', $raw, $match) !== 1) {
            return ['valid' => false, 'reason' => 'unsupported-unit', 'ranges' => []];
        }

        $parts = array_map('trim', explode(',', $match[1]));
        $maxRanges = max(1, min(16, (int)Config::get('security.range_header_max_ranges', 1)));
        if ($parts === [] || count($parts) > $maxRanges) {
            return ['valid' => false, 'reason' => 'too-many-ranges', 'ranges' => $parts];
        }

        $normalized = [];
        foreach ($parts as $part) {
            if ($part === '' || preg_match('/^(\d*)-(\d*)$/', $part, $range) !== 1) {
                return ['valid' => false, 'reason' => 'invalid-range', 'ranges' => $parts];
            }
            $start = $range[1];
            $end = $range[2];
            if ($start === '' && $end === '') {
                return ['valid' => false, 'reason' => 'empty-range', 'ranges' => $parts];
            }
            if (($start !== '' && strlen($start) > 19) || ($end !== '' && strlen($end) > 19)) {
                return ['valid' => false, 'reason' => 'range-overflow', 'ranges' => $parts];
            }
            if ($start !== '' && $end !== '' && (int)$start > (int)$end) {
                return ['valid' => false, 'reason' => 'reversed-range', 'ranges' => $parts];
            }
            if ($start === '' && (int)$end <= 0) {
                return ['valid' => false, 'reason' => 'invalid-suffix', 'ranges' => $parts];
            }
            $normalized[] = $start . '-' . $end;
        }

        $ifRange = trim((string)($server['HTTP_IF_RANGE'] ?? ''));
        if ($ifRange !== '' && preg_match('/[\x00-\x1F\x7F\r\n]/', $ifRange) === 1) {
            return ['valid' => false, 'reason' => 'invalid-if-range', 'ranges' => $normalized];
        }

        return ['valid' => true, 'reason' => 'ok', 'ranges' => $normalized];
    }

    public static function enforce(): void
    {
        $result = self::inspect();
        if ($result['valid']) {
            return;
        }
        if (!headers_sent()) {
            http_response_code(416);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
            header('Accept-Ranges: none');
        }
        echo 'Ungültiger oder nicht unterstützter Range-Header.';
        exit;
    }
}
