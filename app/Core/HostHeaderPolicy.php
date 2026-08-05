<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class HostHeaderPolicy
{
    public static function normalize(?string $host = null): ?string
    {
        $host = trim($host ?? (string)($_SERVER['HTTP_HOST'] ?? ''));
        if ($host === '' || strlen($host) > 253 || preg_match('/[\x00-\x20\x7f]/', $host) === 1) {
            return null;
        }

        if ($host[0] === '[') {
            if (preg_match('/^\[([0-9A-Fa-f:]+)](?::([0-9]{1,5}))?$/', $host, $m) !== 1
                || filter_var($m[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
                return null;
            }
            if (isset($m[2]) && ((int)$m[2] < 1 || (int)$m[2] > 65535)) {
                return null;
            }
            return '[' . strtolower($m[1]) . ']' . (isset($m[2]) ? ':' . (int)$m[2] : '');
        }

        if (preg_match('/^([^:]+)(?::([0-9]{1,5}))?$/', $host, $m) !== 1) {
            return null;
        }
        $name = strtolower(rtrim($m[1], '.'));
        if ($name === '' || (filter_var($name, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false
            && preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*$/', $name) !== 1)) {
            return null;
        }
        if (isset($m[2]) && ((int)$m[2] < 1 || (int)$m[2] > 65535)) {
            return null;
        }
        return $name . (isset($m[2]) ? ':' . (int)$m[2] : '');
    }

    /** @return list<string> */
    public static function allowedHosts(): array
    {
        $configured = trim((string)Config::get('security.allowed_hosts', ''));
        if ($configured === '') {
            $baseHost = parse_url((string)Config::get('app.base_url', ''), PHP_URL_HOST);
            return is_string($baseHost) && $baseHost !== '' ? [strtolower($baseHost)] : [];
        }
        $hosts = [];
        foreach (explode(',', $configured) as $host) {
            $normalized = self::normalize(trim($host));
            if ($normalized !== null) {
                $hosts[$normalized] = true;
                $hosts[preg_replace('/:\d+$/', '', $normalized)] = true;
            }
        }
        return array_keys($hosts);
    }

    public static function isAllowed(?string $host = null): bool
    {
        $normalized = self::normalize($host);
        if ($normalized === null) {
            return false;
        }
        $allowed = self::allowedHosts();
        if ($allowed === []) {
            return true;
        }
        $withoutPort = preg_replace('/:\d+$/', '', $normalized);
        return in_array($normalized, $allowed, true) || in_array($withoutPort, $allowed, true);
    }

    public static function enforce(): void
    {
        if (self::isAllowed()) {
            return;
        }
        if (!headers_sent()) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
        }
        echo 'Ungültiger oder nicht freigegebener Host-Header.';
        exit;
    }
}
