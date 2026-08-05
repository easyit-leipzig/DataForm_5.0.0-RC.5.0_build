<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class ForwardedHeaderPolicy
{
    /** @return array{valid:bool,trusted:bool,reason:string,elements:int} */
    public static function inspect(?array $server = null): array
    {
        $server ??= $_SERVER;
        $value = trim((string)($server['HTTP_FORWARDED'] ?? ''));
        if ($value === '') {
            return ['valid'=>true,'trusted'=>self::isTrustedProxy((string)($server['REMOTE_ADDR'] ?? '')),'reason'=>'absent','elements'=>0];
        }

        $trusted = self::isTrustedProxy((string)($server['REMOTE_ADDR'] ?? ''));
        if (!$trusted) {
            return ['valid'=>true,'trusted'=>false,'reason'=>'untrusted-forwarded-header-stripped','elements'=>0];
        }
        if (!filter_var(Config::get('security.forwarded_header_enabled', true), FILTER_VALIDATE_BOOL)) {
            return ['valid'=>true,'trusted'=>true,'reason'=>'disabled','elements'=>0];
        }
        $maxBytes = max(256, min(65536, (int)Config::get('security.forwarded_header_max_bytes', 8192)));
        if (strlen($value) > $maxBytes) {
            return ['valid'=>false,'trusted'=>true,'reason'=>'header-too-large','elements'=>0];
        }
        if (preg_match('/[\x00-\x1F\x7F\r\n]/', $value) === 1) {
            return ['valid'=>false,'trusted'=>true,'reason'=>'control-character','elements'=>0];
        }

        $elements = self::split($value, ',');
        $maxElements = max(1, min(20, (int)Config::get('security.forwarded_header_max_elements', 5)));
        if ($elements === null || $elements === []) {
            return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-syntax','elements'=>0];
        }
        if (count($elements) > $maxElements) {
            return ['valid'=>false,'trusted'=>true,'reason'=>'too-many-elements','elements'=>count($elements)];
        }

        foreach ($elements as $element) {
            $pairs = self::split($element, ';');
            if ($pairs === null || $pairs === []) {
                return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-element','elements'=>count($elements)];
            }
            $seen = [];
            foreach ($pairs as $pair) {
                if (preg_match('/^([A-Za-z][A-Za-z0-9_-]*)=(.+)$/', trim($pair), $m) !== 1) {
                    return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-pair','elements'=>count($elements)];
                }
                $name = strtolower($m[1]);
                if (!in_array($name, ['by','for','host','proto'], true)) {
                    return ['valid'=>false,'trusted'=>true,'reason'=>'unsupported-parameter','elements'=>count($elements)];
                }
                if (isset($seen[$name])) {
                    return ['valid'=>false,'trusted'=>true,'reason'=>'duplicate-parameter','elements'=>count($elements)];
                }
                $seen[$name] = true;
                $decoded = self::decodeValue(trim($m[2]));
                if ($decoded === null || $decoded === '') {
                    return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-value','elements'=>count($elements)];
                }
                if ($name === 'proto' && !in_array(strtolower($decoded), ['http','https'], true)) {
                    return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-proto','elements'=>count($elements)];
                }
                if ($name === 'host' && TrustedHostResolver::resolve($decoded) === null) {
                    return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-host','elements'=>count($elements)];
                }
                if (($name === 'for' || $name === 'by') && !self::validNode($decoded)) {
                    return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-node','elements'=>count($elements)];
                }
            }
        }

        return ['valid'=>true,'trusted'=>true,'reason'=>'ok','elements'=>count($elements)];
    }

    public static function enforce(): void
    {
        $result = self::inspect();
        if (!$result['trusted']) {
            unset($_SERVER['HTTP_FORWARDED']);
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
        echo 'Ungültiger Forwarded-Header.';
        exit;
    }

    /** @return list<string>|null */
    private static function split(string $value, string $delimiter): ?array
    {
        $parts=[]; $buffer=''; $quoted=false; $escape=false;
        $length=strlen($value);
        for($i=0;$i<$length;$i++){
            $ch=$value[$i];
            if($escape){$buffer.=$ch;$escape=false;continue;}
            if($quoted && $ch==='\\'){$buffer.=$ch;$escape=true;continue;}
            if($ch==='"'){$quoted=!$quoted;$buffer.=$ch;continue;}
            if(!$quoted && $ch===$delimiter){$part=trim($buffer);if($part==='')return null;$parts[]=$part;$buffer='';continue;}
            $buffer.=$ch;
        }
        if($quoted || $escape)return null;
        $part=trim($buffer); if($part==='')return null; $parts[]=$part;
        return $parts;
    }

    private static function decodeValue(string $value): ?string
    {
        if ($value === '') return null;
        if ($value[0] === '"') {
            if (strlen($value) < 2 || substr($value, -1) !== '"') return null;
            $inner = substr($value, 1, -1);
            if (preg_match('/(?<!\\\\)"/', $inner) === 1) return null;
            return preg_replace('/\\\\(.)/s', '$1', $inner);
        }
        return preg_match('/^[A-Za-z0-9._:\[\]-]+$/', $value) === 1 ? $value : null;
    }

    private static function validNode(string $value): bool
    {
        if (strcasecmp($value, 'unknown') === 0 || str_starts_with($value, '_')) return true;
        $node = $value;
        if (str_starts_with($node, '[')) {
            if (preg_match('/^\[([^]]+)](?::[0-9]{1,5})?$/', $node, $m) !== 1) return false;
            return filter_var($m[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
        }
        if (preg_match('/^([^:]+)(?::[0-9]{1,5})?$/', $node, $m) !== 1) return false;
        return filter_var($m[1], FILTER_VALIDATE_IP) !== false;
    }

    private static function isTrustedProxy(string $remote): bool
    {
        $remote=trim($remote);
        if($remote==='' || filter_var($remote,FILTER_VALIDATE_IP)===false)return false;
        $trusted=array_filter(array_map('trim',explode(',',(string)Config::get('security.trusted_proxies',''))));
        return in_array($remote,$trusted,true);
    }
}
