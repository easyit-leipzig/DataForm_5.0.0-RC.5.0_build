<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class SessionIntegrity
{
    private const SESSION_KEY = '_session_integrity';

    public static function bindCurrentRequest(): void
    {
        $binding = [
            'bound_at' => time(),
        ];

        if (self::userAgentBindingEnabled()) {
            $binding['user_agent_sha256'] = self::currentUserAgentHash();
        }

        if (self::ipPrefixBindingEnabled()) {
            $binding['ip_prefix_sha256'] = self::currentIpPrefixHash();
        }

        if (count($binding) === 1) {
            Session::remove(self::SESSION_KEY);
            return;
        }

        Session::set(self::SESSION_KEY, $binding);
    }

    public static function validateCurrentRequest(): bool
    {
        if (!self::userAgentBindingEnabled() && !self::ipPrefixBindingEnabled()) {
            return true;
        }

        $bound = Session::get(self::SESSION_KEY);
        if (!is_array($bound)) {
            return false;
        }

        if (self::userAgentBindingEnabled()) {
            $expectedUserAgent = (string)($bound['user_agent_sha256'] ?? '');
            if (preg_match('/^[a-f0-9]{64}$/', $expectedUserAgent) !== 1
                || !hash_equals($expectedUserAgent, self::currentUserAgentHash())) {
                return false;
            }
        }

        if (self::ipPrefixBindingEnabled()) {
            $expectedIpPrefix = (string)($bound['ip_prefix_sha256'] ?? '');
            if (preg_match('/^[a-f0-9]{64}$/', $expectedIpPrefix) !== 1
                || !hash_equals($expectedIpPrefix, self::currentIpPrefixHash())) {
                return false;
            }
        }

        return true;
    }

    public static function clear(): void
    {
        Session::remove(self::SESSION_KEY);
    }

    private static function currentUserAgentHash(): string
    {
        $userAgent = trim((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if ($userAgent === '') {
            $userAgent = 'unknown-user-agent';
        }
        return hash('sha256', $userAgent);
    }

    private static function currentIpPrefixHash(): string
    {
        $remoteAddress = ClientAddressResolver::address();
        $normalized = self::normalizedNetworkPrefix($remoteAddress);
        return hash('sha256', $normalized);
    }

    private static function normalizedNetworkPrefix(string $ipAddress): string
    {
        $packed = @inet_pton($ipAddress);
        if ($packed === false) {
            return 'unknown-network-prefix';
        }

        $maximumBits = strlen($packed) === 4 ? 32 : 128;
        $configuredBits = strlen($packed) === 4
            ? (int)Config::get('session.ipv4_prefix_length', 24)
            : (int)Config::get('session.ipv6_prefix_length', 64);
        $prefixBits = max(0, min($maximumBits, $configuredBits));

        $bytes = array_values(unpack('C*', $packed));
        foreach ($bytes as $index => $byte) {
            $firstBit = $index * 8;
            $remaining = $prefixBits - $firstBit;
            if ($remaining >= 8) {
                continue;
            }
            if ($remaining <= 0) {
                $bytes[$index] = 0;
                continue;
            }
            $mask = (0xFF << (8 - $remaining)) & 0xFF;
            $bytes[$index] = $byte & $mask;
        }

        $network = pack('C*', ...$bytes);
        $printable = inet_ntop($network);
        return ($printable === false ? 'unknown-network-prefix' : $printable) . '/' . $prefixBits;
    }

    private static function userAgentBindingEnabled(): bool
    {
        return filter_var(
            Config::get('session.bind_user_agent', true),
            FILTER_VALIDATE_BOOL,
            FILTER_NULL_ON_FAILURE
        ) !== false;
    }

    private static function ipPrefixBindingEnabled(): bool
    {
        return filter_var(
            Config::get('session.bind_ip_prefix', false),
            FILTER_VALIDATE_BOOL,
            FILTER_NULL_ON_FAILURE
        ) === true;
    }
}
