<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class ConnectionHeaderPolicy
{
    /** @return array{valid:bool,reason:string,tokens:list<string>} */
    public static function inspect(?array $server = null): array
    {
        $server ??= $_SERVER;
        $connection = trim((string)($server['HTTP_CONNECTION'] ?? ''));
        $proxyConnection = trim((string)($server['HTTP_PROXY_CONNECTION'] ?? ''));
        if ($connection === '' && $proxyConnection === '') {
            return ['valid' => true, 'reason' => 'absent', 'tokens' => []];
        }

        $enabled = filter_var(Config::get('security.connection_header_enabled', true), FILTER_VALIDATE_BOOL);
        if (!$enabled) {
            return ['valid' => false, 'reason' => 'disabled', 'tokens' => []];
        }
        if ($connection !== '' && $proxyConnection !== '') {
            return ['valid' => false, 'reason' => 'ambiguous-headers', 'tokens' => []];
        }

        $raw = $connection !== '' ? $connection : $proxyConnection;
        $maxBytes = max(32, min(4096, (int)Config::get('security.connection_header_max_bytes', 256)));
        if (strlen($raw) > $maxBytes) {
            return ['valid' => false, 'reason' => 'header-too-large', 'tokens' => []];
        }
        if (preg_match('/[\x00-\x1F\x7F\r\n]/', $raw) === 1) {
            return ['valid' => false, 'reason' => 'control-character', 'tokens' => []];
        }

        $protocol = strtoupper(trim((string)($server['SERVER_PROTOCOL'] ?? 'HTTP/1.1')));
        if (in_array($protocol, ['HTTP/2', 'HTTP/2.0', 'HTTP/3', 'HTTP/3.0'], true)) {
            return ['valid' => false, 'reason' => 'forbidden-for-protocol', 'tokens' => []];
        }

        $parts = array_map(static fn(string $v): string => strtolower(trim($v)), explode(',', $raw));
        $maxTokens = max(1, min(32, (int)Config::get('security.connection_header_max_tokens', 8)));
        if ($parts === [] || count($parts) > $maxTokens) {
            return ['valid' => false, 'reason' => 'too-many-tokens', 'tokens' => $parts];
        }

        $allowed = array_values(array_filter(array_map(
            static fn(string $v): string => strtolower(trim($v)),
            explode(',', (string)Config::get('security.connection_header_allowed_tokens', 'close,keep-alive'))
        ), static fn(string $v): bool => $v !== ''));
        $forbidden = [
            'authorization','cookie','set-cookie','host','content-length','transfer-encoding',
            'forwarded','x-forwarded-for','x-forwarded-host','x-forwarded-proto','x-forwarded-port',
            'proxy-authorization','proxy-authenticate','trailer','te','upgrade'
        ];
        $seen = [];
        foreach ($parts as $token) {
            if ($token === '' || preg_match('/^[!#$%&\'*+.^_`|~0-9a-z-]+$/', $token) !== 1) {
                return ['valid' => false, 'reason' => 'invalid-token', 'tokens' => $parts];
            }
            if (isset($seen[$token])) {
                return ['valid' => false, 'reason' => 'duplicate-token', 'tokens' => $parts];
            }
            $seen[$token] = true;
            if (in_array($token, $forbidden, true)) {
                return ['valid' => false, 'reason' => 'forbidden-token', 'tokens' => $parts];
            }
            if (!in_array($token, $allowed, true)) {
                return ['valid' => false, 'reason' => 'unsupported-token', 'tokens' => $parts];
            }
        }
        return ['valid' => true, 'reason' => 'ok', 'tokens' => $parts];
    }

    public static function enforce(): void
    {
        $result = self::inspect();
        if ($result['valid']) {
            return;
        }
        unset($_SERVER['HTTP_CONNECTION'], $_SERVER['HTTP_PROXY_CONNECTION']);
        if (!headers_sent()) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
            header('Connection: close');
        }
        echo 'Ungültiger verbindungsspezifischer HTTP-Header.';
        exit;
    }
}
