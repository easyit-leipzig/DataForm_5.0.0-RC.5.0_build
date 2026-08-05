<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class TrustedHostResolver
{
    /** @return array{host:string,name:string,port:?int,is_ip:bool}|null */
    public static function resolve(?string $host = null): ?array
    {
        $normalized = HostHeaderPolicy::normalize($host);
        if ($normalized === null || !HostHeaderPolicy::isAllowed($normalized)) {
            return null;
        }

        if ($normalized[0] === '[') {
            if (preg_match('/^\[([^]]+)](?::([0-9]{1,5}))?$/', $normalized, $m) !== 1) {
                return null;
            }
            return [
                'host' => $normalized,
                'name' => strtolower($m[1]),
                'port' => isset($m[2]) ? (int)$m[2] : null,
                'is_ip' => true,
            ];
        }

        $name = $normalized;
        $port = null;
        if (preg_match('/^(.+):([0-9]{1,5})$/', $normalized, $m) === 1) {
            $name = $m[1];
            $port = (int)$m[2];
        }

        return [
            'host' => $normalized,
            'name' => $name,
            'port' => $port,
            'is_ip' => filter_var($name, FILTER_VALIDATE_IP) !== false,
        ];
    }

    public static function trustedHost(?string $host = null): ?string
    {
        return self::resolve($host)['host'] ?? null;
    }
}
