<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class ProxyHeaderPolicy
{
    private const FORWARDED_KEYS = [
        'HTTP_FORWARDED',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED_HOST',
        'HTTP_X_FORWARDED_PROTO',
        'HTTP_X_FORWARDED_PORT',
    ];

    /** @return array{valid:bool,trusted:bool,reason:string,hops:int} */
    public static function inspect(?array $server = null): array
    {
        $server ??= $_SERVER;
        $remote = trim((string)($server['REMOTE_ADDR'] ?? ''));
        $trusted = self::isTrustedProxy($remote);
        $present = array_filter(self::FORWARDED_KEYS, static fn(string $key): bool => trim((string)($server[$key] ?? '')) !== '');

        if (!$trusted) {
            return ['valid'=>true,'trusted'=>false,'reason'=>$present === [] ? 'ok' : 'untrusted-forwarded-headers-stripped','hops'=>0];
        }

        $maxHops = max(1, min(20, (int)Config::get('security.proxy_forwarded_max_hops', 5)));
        foreach ($present as $key) {
            $value = (string)$server[$key];
            if (preg_match('/[\x00-\x1F\x7F\r\n]/', $value) === 1) {
                return ['valid'=>false,'trusted'=>true,'reason'=>'control-character','hops'=>0];
            }
            $parts = array_map('trim', explode(',', $value));
            if (count($parts) > $maxHops) {
                return ['valid'=>false,'trusted'=>true,'reason'=>'too-many-proxy-hops','hops'=>count($parts)];
            }
        }

        $proto = self::first($server, 'HTTP_X_FORWARDED_PROTO');
        if ($proto !== '' && !in_array(strtolower($proto), ['http','https'], true)) {
            return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-forwarded-proto','hops'=>1];
        }

        $port = self::first($server, 'HTTP_X_FORWARDED_PORT');
        if ($port !== '' && (preg_match('/^[0-9]{1,5}$/', $port) !== 1 || (int)$port < 1 || (int)$port > 65535)) {
            return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-forwarded-port','hops'=>1];
        }

        $xff = trim((string)($server['HTTP_X_FORWARDED_FOR'] ?? ''));
        $hops = 0;
        if ($xff !== '') {
            $ips = array_map('trim', explode(',', $xff));
            $hops = count($ips);
            foreach ($ips as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
                    return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-forwarded-for','hops'=>$hops];
                }
            }
        }

        $host = self::first($server, 'HTTP_X_FORWARDED_HOST');
        if ($host !== '' && preg_match('/^(?:\[[0-9A-Fa-f:.]+\]|[A-Za-z0-9.-]+)(?::[0-9]{1,5})?$/', $host) !== 1) {
            return ['valid'=>false,'trusted'=>true,'reason'=>'invalid-forwarded-host','hops'=>max(1,$hops)];
        }

        return ['valid'=>true,'trusted'=>true,'reason'=>'ok','hops'=>$hops];
    }

    public static function enforce(): void
    {
        $result = self::inspect();
        if (!$result['trusted']) {
            foreach (self::FORWARDED_KEYS as $key) {
                unset($_SERVER[$key]);
            }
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
        echo 'Ungültige Proxy-Weiterleitungsheader.';
        exit;
    }

    private static function first(array $server, string $key): string
    {
        return trim(explode(',', (string)($server[$key] ?? ''))[0] ?? '');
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
