<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class ClientAddressResolver
{
    /** @return array{valid:bool,address:string,source:string,reason:string,chain:list<string>} */
    public static function resolve(?array $server = null): array
    {
        $server ??= $_SERVER;
        $remote = trim((string)($server['REMOTE_ADDR'] ?? ''));
        if (filter_var($remote, FILTER_VALIDATE_IP) === false) {
            return ['valid' => false, 'address' => '', 'source' => 'none', 'reason' => 'invalid-remote-address', 'chain' => []];
        }

        if (!self::isTrustedProxy($remote)) {
            return ['valid' => true, 'address' => $remote, 'source' => 'remote_addr', 'reason' => 'direct-client', 'chain' => [$remote]];
        }

        $raw = trim((string)($server['HTTP_X_FORWARDED_FOR'] ?? ''));
        if ($raw === '') {
            return ['valid' => true, 'address' => $remote, 'source' => 'remote_addr', 'reason' => 'trusted-proxy-without-forwarded-for', 'chain' => [$remote]];
        }
        if (preg_match('/[\x00-\x1F\x7F\r\n]/', $raw) === 1) {
            return ['valid' => false, 'address' => '', 'source' => 'x_forwarded_for', 'reason' => 'control-character', 'chain' => []];
        }

        $maxHops = max(1, min(20, (int)Config::get('security.proxy_forwarded_max_hops', 5)));
        $parts = array_values(array_filter(array_map('trim', explode(',', $raw)), static fn(string $value): bool => $value !== ''));
        if ($parts === [] || count($parts) > $maxHops) {
            return ['valid' => false, 'address' => '', 'source' => 'x_forwarded_for', 'reason' => $parts === [] ? 'empty-forwarded-chain' : 'too-many-proxy-hops', 'chain' => $parts];
        }
        foreach ($parts as $part) {
            if (filter_var($part, FILTER_VALIDATE_IP) === false) {
                return ['valid' => false, 'address' => '', 'source' => 'x_forwarded_for', 'reason' => 'invalid-forwarded-address', 'chain' => $parts];
            }
        }

        // Starting at the transport peer, skip only explicitly trusted proxy addresses.
        $chain = array_merge($parts, [$remote]);
        for ($index = count($chain) - 1; $index >= 0; $index--) {
            if (!self::isTrustedProxy($chain[$index])) {
                return ['valid' => true, 'address' => $chain[$index], 'source' => 'x_forwarded_for', 'reason' => 'resolved', 'chain' => $chain];
            }
        }

        return ['valid' => true, 'address' => $parts[0], 'source' => 'x_forwarded_for', 'reason' => 'all-hops-trusted', 'chain' => $chain];
    }

    public static function address(?array $server = null): string
    {
        $result = self::resolve($server);
        return $result['valid'] ? $result['address'] : '';
    }

    private static function isTrustedProxy(string $address): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }
        $trusted = array_values(array_filter(array_map('trim', explode(',', (string)Config::get('security.trusted_proxies', '')))));
        return in_array($address, $trusted, true);
    }
}
