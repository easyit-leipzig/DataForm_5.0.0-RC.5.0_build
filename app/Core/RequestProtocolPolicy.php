<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class RequestProtocolPolicy
{
    /** @return array{valid:bool,reason:string,protocol:string,target:string} */
    public static function inspect(?array $server = null): array
    {
        $server ??= $_SERVER;
        $protocol = strtoupper(trim((string)($server['SERVER_PROTOCOL'] ?? 'HTTP/1.1')));
        $target = (string)($server['REQUEST_URI'] ?? '/');
        $allowed = self::allowedProtocols();
        $maxLength = max(256, min(65535, (int)Config::get('REQUEST_TARGET_MAX_LENGTH', '8192')));

        if (!in_array($protocol, $allowed, true)) {
            return ['valid'=>false,'reason'=>'unsupported-protocol','protocol'=>$protocol,'target'=>$target];
        }
        if ($target === '' || strlen($target) > $maxLength) {
            return ['valid'=>false,'reason'=>$target === '' ? 'empty-target' : 'target-too-long','protocol'=>$protocol,'target'=>$target];
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $target) === 1) {
            return ['valid'=>false,'reason'=>'control-character','protocol'=>$protocol,'target'=>$target];
        }
        if (str_contains($target, '#')) {
            return ['valid'=>false,'reason'=>'fragment-not-allowed','protocol'=>$protocol,'target'=>$target];
        }
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $target) === 1) {
            return ['valid'=>false,'reason'=>'absolute-form-not-allowed','protocol'=>$protocol,'target'=>$target];
        }
        if ($target !== '*' && !str_starts_with($target, '/')) {
            return ['valid'=>false,'reason'=>'invalid-target-form','protocol'=>$protocol,'target'=>$target];
        }
        if ($target === '*' && strtoupper((string)($server['REQUEST_METHOD'] ?? 'GET')) !== 'OPTIONS') {
            return ['valid'=>false,'reason'=>'asterisk-only-for-options','protocol'=>$protocol,'target'=>$target];
        }
        return ['valid'=>true,'reason'=>'ok','protocol'=>$protocol,'target'=>$target];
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
        echo 'Ungültiges HTTP-Protokoll oder Request-Target.';
        exit;
    }

    /** @return list<string> */
    private static function allowedProtocols(): array
    {
        $raw = (string)Config::get('REQUEST_ALLOWED_PROTOCOLS', 'HTTP/1.0,HTTP/1.1,HTTP/2,HTTP/3');
        $items = array_values(array_unique(array_filter(array_map(
            static fn(string $v): string => strtoupper(trim($v)),
            explode(',', $raw)
        ), static fn(string $v): bool => preg_match('#^HTTP/(?:1\\.[01]|2|3)$#', $v) === 1)));
        return $items !== [] ? $items : ['HTTP/1.0','HTTP/1.1','HTTP/2','HTTP/3'];
    }
}
