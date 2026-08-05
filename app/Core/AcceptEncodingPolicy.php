<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class AcceptEncodingPolicy
{
    /** @return array{valid:bool,reason:string,encodings:array<string,float>} */
    public static function inspect(?string $header = null): array
    {
        $header ??= trim((string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''));
        if ($header === '') {
            return ['valid' => true, 'reason' => 'absent', 'encodings' => ['identity' => 1.0]];
        }

        $maxBytes = max(64, min(4096, (int)Config::get('security.accept_encoding_max_bytes', 512)));
        if (strlen($header) > $maxBytes) {
            return ['valid' => false, 'reason' => 'header-too-large', 'encodings' => []];
        }
        if (preg_match('/[\x00-\x1F\x7F\r\n]/', $header) === 1) {
            return ['valid' => false, 'reason' => 'control-character', 'encodings' => []];
        }

        $maxCodings = max(1, min(32, (int)Config::get('security.accept_encoding_max_codings', 8)));
        $parts = array_map('trim', explode(',', $header));
        if ($parts === [] || count($parts) > $maxCodings) {
            return ['valid' => false, 'reason' => 'too-many-codings', 'encodings' => []];
        }

        $encodings = [];
        foreach ($parts as $part) {
            if ($part === '') {
                return ['valid' => false, 'reason' => 'empty-coding', 'encodings' => []];
            }
            $segments = array_map('trim', explode(';', $part));
            $coding = strtolower((string)array_shift($segments));
            if (preg_match('/^(?:\*|[a-z0-9][a-z0-9._-]*)$/D', $coding) !== 1) {
                return ['valid' => false, 'reason' => 'invalid-coding', 'encodings' => []];
            }
            if (array_key_exists($coding, $encodings)) {
                return ['valid' => false, 'reason' => 'duplicate-coding', 'encodings' => $encodings];
            }

            $quality = 1.0;
            foreach ($segments as $parameter) {
                if (preg_match('/^q=(0(?:\.\d{0,3})?|1(?:\.0{0,3})?)$/iD', $parameter, $match) !== 1) {
                    return ['valid' => false, 'reason' => 'invalid-parameter', 'encodings' => $encodings];
                }
                $quality = (float)$match[1];
            }
            $encodings[$coding] = $quality;
        }

        $supported = self::supportedEncodings();
        $acceptable = false;
        foreach ($supported as $coding) {
            $q = $encodings[$coding] ?? $encodings['*'] ?? ($coding === 'identity' ? 1.0 : 0.0);
            if ($q > 0.0) {
                $acceptable = true;
                break;
            }
        }
        if (!$acceptable) {
            return ['valid' => false, 'reason' => 'no-supported-coding', 'encodings' => $encodings];
        }

        return ['valid' => true, 'reason' => 'ok', 'encodings' => $encodings];
    }

    /** @return list<string> */
    public static function supportedEncodings(): array
    {
        $raw = (string)Config::get('security.accept_encoding_supported', 'identity,gzip,deflate,br');
        $out = [];
        foreach (explode(',', $raw) as $value) {
            $value = strtolower(trim($value));
            if ($value !== '' && preg_match('/^[a-z0-9][a-z0-9._-]*$/D', $value) === 1) {
                $out[] = $value;
            }
        }
        if (!in_array('identity', $out, true)) {
            $out[] = 'identity';
        }
        return array_values(array_unique($out));
    }

    public static function enforce(): void
    {
        $result = self::inspect();
        if ($result['valid']) {
            return;
        }
        $status = $result['reason'] === 'no-supported-coding' ? 406 : 400;
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
            header('Vary: Accept-Encoding');
        }
        echo $status === 406
            ? 'Keine unterstützte Antwortkomprimierung verfügbar.'
            : 'Ungültiger Accept-Encoding-Header.';
        exit;
    }
}
