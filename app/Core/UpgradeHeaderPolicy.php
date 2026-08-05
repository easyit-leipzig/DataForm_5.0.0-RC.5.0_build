<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class UpgradeHeaderPolicy
{
    /** @return array{valid:bool,reason:string,protocols:list<string>} */
    public static function inspect(?array $server = null): array
    {
        $server ??= $_SERVER;
        $raw = trim((string)($server['HTTP_UPGRADE'] ?? ''));
        if ($raw === '') {
            return ['valid' => true, 'reason' => 'absent', 'protocols' => []];
        }

        $enabled = filter_var(Config::get('security.upgrade_header_enabled', false), FILTER_VALIDATE_BOOL);
        if (!$enabled) {
            return ['valid' => false, 'reason' => 'disabled', 'protocols' => []];
        }

        $maxBytes = max(16, min(1024, (int)Config::get('security.upgrade_header_max_bytes', 128)));
        if (strlen($raw) > $maxBytes) {
            return ['valid' => false, 'reason' => 'header-too-large', 'protocols' => []];
        }
        if (preg_match('/[\x00-\x1F\x7F\r\n]/', $raw) === 1) {
            return ['valid' => false, 'reason' => 'control-character', 'protocols' => []];
        }

        $httpProtocol = strtoupper(trim((string)($server['SERVER_PROTOCOL'] ?? 'HTTP/1.1')));
        if (in_array($httpProtocol, ['HTTP/2', 'HTTP/2.0', 'HTTP/3', 'HTTP/3.0'], true)) {
            return ['valid' => false, 'reason' => 'forbidden-for-protocol', 'protocols' => []];
        }

        $connection = strtolower((string)($server['HTTP_CONNECTION'] ?? ''));
        $connectionTokens = array_filter(array_map('trim', explode(',', $connection)), static fn(string $v): bool => $v !== '');
        if (!in_array('upgrade', $connectionTokens, true)) {
            return ['valid' => false, 'reason' => 'connection-token-missing', 'protocols' => []];
        }

        $protocols = array_map(static fn(string $v): string => strtolower(trim($v)), explode(',', $raw));
        $maxProtocols = max(1, min(8, (int)Config::get('security.upgrade_header_max_protocols', 1)));
        if ($protocols === [] || count($protocols) > $maxProtocols) {
            return ['valid' => false, 'reason' => 'too-many-protocols', 'protocols' => $protocols];
        }

        $allowed = array_values(array_filter(array_map(
            static fn(string $v): string => strtolower(trim($v)),
            explode(',', (string)Config::get('security.upgrade_header_allowed_protocols', ''))
        ), static fn(string $v): bool => $v !== ''));

        $seen = [];
        foreach ($protocols as $protocol) {
            if ($protocol === '' || preg_match('/^[!#$%&\'*+.^_`|~0-9a-z-]+(?:\/[0-9a-z._-]+)?$/', $protocol) !== 1) {
                return ['valid' => false, 'reason' => 'invalid-protocol', 'protocols' => $protocols];
            }
            if (isset($seen[$protocol])) {
                return ['valid' => false, 'reason' => 'duplicate-protocol', 'protocols' => $protocols];
            }
            $seen[$protocol] = true;
            if (!in_array($protocol, $allowed, true)) {
                return ['valid' => false, 'reason' => 'unsupported-protocol', 'protocols' => $protocols];
            }
        }

        return ['valid' => true, 'reason' => 'ok', 'protocols' => $protocols];
    }

    public static function enforce(): void
    {
        $result = self::inspect();
        if ($result['valid']) {
            return;
        }
        unset($_SERVER['HTTP_UPGRADE']);
        if (!headers_sent()) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
            header('Connection: close');
        }
        echo 'Ungültiger HTTP-Upgrade-Header.';
        exit;
    }
}
