<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class AcceptCharsetPolicy
{
    /** @return array{valid:bool,reason:string,charsets:array<string,float>} */
    public static function inspect(?string $header = null): array
    {
        $header ??= trim((string)($_SERVER['HTTP_ACCEPT_CHARSET'] ?? ''));
        if ($header === '') {
            return ['valid' => true, 'reason' => 'absent', 'charsets' => []];
        }
        $maxBytes = max(64, min(4096, (int)Config::get('security.accept_charset_max_bytes', 256)));
        if (strlen($header) > $maxBytes) return ['valid'=>false,'reason'=>'header-too-large','charsets'=>[]];
        if (preg_match('/[\x00-\x1F\x7F\r\n]/', $header) === 1) return ['valid'=>false,'reason'=>'control-character','charsets'=>[]];
        $parts = array_map('trim', explode(',', $header));
        $maxRanges = max(1, min(32, (int)Config::get('security.accept_charset_max_ranges', 8)));
        if (count($parts) > $maxRanges) return ['valid'=>false,'reason'=>'too-many-ranges','charsets'=>[]];
        $charsets = [];
        foreach ($parts as $part) {
            if ($part === '') return ['valid'=>false,'reason'=>'empty-range','charsets'=>$charsets];
            $segments = array_map('trim', explode(';', $part));
            $charset = strtolower((string)array_shift($segments));
            if (preg_match('/^(?:\*|[a-z0-9][a-z0-9._-]{0,63})$/iD', $charset) !== 1) return ['valid'=>false,'reason'=>'invalid-charset','charsets'=>$charsets];
            if (isset($charsets[$charset])) return ['valid'=>false,'reason'=>'duplicate-charset','charsets'=>$charsets];
            $q = 1.0;
            foreach ($segments as $parameter) {
                if (preg_match('/^q=(0(?:\.\d{0,3})?|1(?:\.0{0,3})?)$/iD', $parameter, $m) !== 1) return ['valid'=>false,'reason'=>'invalid-parameter','charsets'=>$charsets];
                $q = (float)$m[1];
            }
            $charsets[$charset] = $q;
        }
        return ['valid'=>true,'reason'=>'ok','charsets'=>$charsets];
    }

    /** @return list<string> */
    public static function supportedCharsets(): array
    {
        $raw = (string)Config::get('security.accept_charset_supported', 'utf-8');
        $out = [];
        foreach (explode(',', $raw) as $value) {
            $value = strtolower(trim($value));
            if ($value !== '' && preg_match('/^[a-z0-9][a-z0-9._-]{0,63}$/iD', $value) === 1) $out[] = $value;
        }
        return array_values(array_unique($out));
    }

    public static function isAcceptable(?string $header = null): bool
    {
        $r = self::inspect($header);
        if (!$r['valid']) return false;
        if ($r['charsets'] === []) return true;
        $supported = self::supportedCharsets();
        foreach ($r['charsets'] as $charset => $q) {
            if ($q <= 0) continue;
            if ($charset === '*' || in_array($charset, $supported, true)) return true;
        }
        return false;
    }

    public static function enforce(): void
    {
        $r = self::inspect();
        if ($r['valid'] && self::isAcceptable()) return;
        if (!headers_sent()) {
            http_response_code($r['valid'] ? 406 : 400);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
            header('Vary: Accept-Charset');
        }
        echo $r['valid'] ? 'Kein unterstützter Zeichensatz akzeptiert.' : 'Ungültiger Accept-Charset-Header.';
        exit;
    }
}
