<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class ViaHeaderPolicy
{
    /** @return array{valid:bool,trusted:bool,reason:string,elements:int} */
    public static function inspect(?array $server = null): array
    {
        $server ??= $_SERVER;
        $value = trim((string)($server['HTTP_VIA'] ?? ''));
        $remote = trim((string)($server['REMOTE_ADDR'] ?? ''));
        $trusted = self::isTrustedProxy($remote);

        if ($value === '') {
            return ['valid'=>true,'trusted'=>$trusted,'reason'=>'absent','elements'=>0];
        }
        if (!$trusted) {
            return ['valid'=>true,'trusted'=>false,'reason'=>'untrusted-via-header-stripped','elements'=>0];
        }
        if (!filter_var(Config::get('security.via_header_enabled', true), FILTER_VALIDATE_BOOL)) {
            return ['valid'=>true,'trusted'=>true,'reason'=>'disabled','elements'=>0];
        }

        $maxBytes = max(128, min(32768, (int)Config::get('security.via_header_max_bytes', 2048)));
        if (strlen($value) > $maxBytes) {
            return ['valid'=>false,'trusted'=>true,'reason'=>'header-too-large','elements'=>0];
        }
        if (preg_match('/[\x00-\x1F\x7F\r\n]/', $value) === 1) {
            return ['valid'=>false,'trusted'=>true,'reason'=>'control-character','elements'=>0];
        }

        $elements = array_map('trim', explode(',', $value));
        if ($elements === [] || in_array('', $elements, true)) {
            return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-syntax','elements'=>0];
        }
        $maxElements = max(1, min(20, (int)Config::get('security.via_header_max_elements', 5)));
        if (count($elements) > $maxElements) {
            return ['valid'=>false,'trusted'=>true,'reason'=>'too-many-elements','elements'=>count($elements)];
        }

        $seen = [];
        foreach ($elements as $element) {
            if (preg_match('/^(HTTP\/)?([0-9]+(?:\.[0-9]+)?)\s+([^\s()]+)(?:\s+\(([^()]*)\))?$/i', $element, $m) !== 1) {
                return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-element','elements'=>count($elements)];
            }
            $version = strtoupper(($m[1] ?? '') . $m[2]);
            if (!in_array($version, ['1.0','1.1','2','2.0','3','3.0','HTTP/1.0','HTTP/1.1','HTTP/2','HTTP/2.0','HTTP/3','HTTP/3.0'], true)) {
                return ['valid'=>false,'trusted'=>true,'reason'=>'unsupported-protocol','elements'=>count($elements)];
            }
            $receivedBy = strtolower($m[3]);
            if (strlen($receivedBy) > 255 || preg_match('/^(?:\[[0-9A-Fa-f:.]+\]|[A-Za-z0-9._-]+)(?::[0-9]{1,5})?$/', $m[3]) !== 1) {
                return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-received-by','elements'=>count($elements)];
            }
            if (isset($seen[$receivedBy])) {
                return ['valid'=>false,'trusted'=>true,'reason'=>'duplicate-hop','elements'=>count($elements)];
            }
            $seen[$receivedBy] = true;
            if (isset($m[4]) && strlen($m[4]) > 256) {
                return ['valid'=>false,'trusted'=>true,'reason'=>'comment-too-large','elements'=>count($elements)];
            }
        }

        return ['valid'=>true,'trusted'=>true,'reason'=>'ok','elements'=>count($elements)];
    }

    public static function enforce(): void
    {
        $result = self::inspect();
        if (!$result['trusted']) {
            unset($_SERVER['HTTP_VIA']);
            return;
        }
        if ($result['valid']) {
            return;
        }
        if (!headers_sent()) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
            header('Connection: close');
        }
        echo 'Ungültiger Via-Header.';
        exit;
    }

    private static function isTrustedProxy(string $remote): bool
    {
        if ($remote === '' || filter_var($remote, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        $trusted = array_filter(array_map('trim', explode(',', (string)Config::get('security.trusted_proxies', ''))));
        return in_array($remote, $trusted, true);
    }
}
