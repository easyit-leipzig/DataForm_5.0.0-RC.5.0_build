<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class TrailerHeaderPolicy
{
    /** @return array{valid:bool,reason:string,trailers:list<string>} */
    public static function inspect(?array $server = null): array
    {
        $server ??= $_SERVER;
        $trailer = trim((string)($server['HTTP_TRAILER'] ?? ''));
        $te = trim((string)($server['HTTP_TE'] ?? ''));
        if ($trailer === '' && $te === '') {
            return ['valid' => true, 'reason' => 'absent', 'trailers' => []];
        }

        $enabled = filter_var(Config::get('security.request_trailers_enabled', false), FILTER_VALIDATE_BOOL);
        $maxBytes = max(32, min(8192, (int)Config::get('security.request_trailer_max_bytes', 1024)));
        if (strlen($trailer) + strlen($te) > $maxBytes) {
            return ['valid' => false, 'reason' => 'header-too-large', 'trailers' => []];
        }
        if (preg_match('/[\x00-\x1F\x7F\r\n]/', $trailer . $te) === 1) {
            return ['valid' => false, 'reason' => 'control-character', 'trailers' => []];
        }
        if (!$enabled) {
            return ['valid' => false, 'reason' => 'trailers-disabled', 'trailers' => []];
        }

        if ($te !== '' && strtolower($te) !== 'trailers') {
            return ['valid' => false, 'reason' => 'unsupported-te', 'trailers' => []];
        }
        if ($trailer === '') {
            return ['valid' => false, 'reason' => 'trailer-declaration-required', 'trailers' => []];
        }

        $names = array_map(static fn(string $v): string => strtolower(trim($v)), explode(',', $trailer));
        if (in_array('', $names, true) || count($names) !== count(array_unique($names))) {
            return ['valid' => false, 'reason' => 'invalid-trailer-list', 'trailers' => $names];
        }
        $forbidden = ['authorization','cookie','content-length','host','transfer-encoding','connection','trailer'];
        foreach ($names as $name) {
            if (preg_match('/^[a-z0-9!#$%&\'*+.^_`|~-]+$/', $name) !== 1) {
                return ['valid' => false, 'reason' => 'invalid-trailer-name', 'trailers' => $names];
            }
            if (in_array($name, $forbidden, true)) {
                return ['valid' => false, 'reason' => 'forbidden-trailer-name', 'trailers' => $names];
            }
        }
        return ['valid' => true, 'reason' => 'ok', 'trailers' => $names];
    }

    public static function enforce(): void
    {
        $result = self::inspect();
        if ($result['valid']) {
            return;
        }
        if (!headers_sent()) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
            header('Connection: close');
        }
        echo 'Ungültige HTTP-Trailer-Anfrage.';
        exit;
    }
}
