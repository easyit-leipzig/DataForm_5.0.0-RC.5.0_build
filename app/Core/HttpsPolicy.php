<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class HttpsPolicy
{
    public static function isSecureRequest(): bool
    {
        if ((!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443') {
            return true;
        }

        if (!self::isTrustedProxy()) {
            return false;
        }

        $proto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0] ?? ''));
        return $proto === 'https';
    }

    public static function enforce(): void
    {
        if (!filter_var(Config::get('security.https_enforce', false), FILTER_VALIDATE_BOOL)
            || self::isSecureRequest()
            || headers_sent()) {
            return;
        }

        $target = self::httpsTarget();
        if ($target === null) {
            return;
        }

        header('Location: ' . $target, true, 308);
        exit;
    }

    public static function hstsEnabled(): bool
    {
        return self::isSecureRequest()
            && filter_var(Config::get('security.hsts_enabled', false), FILTER_VALIDATE_BOOL);
    }

    public static function hstsHeaderValue(): string
    {
        $maxAge = max(300, min(63072000, (int) Config::get('security.hsts_max_age', 31536000)));
        $value = 'max-age=' . $maxAge;
        if (filter_var(Config::get('security.hsts_include_subdomains', false), FILTER_VALIDATE_BOOL)) {
            $value .= '; includeSubDomains';
        }
        if (filter_var(Config::get('security.hsts_preload', false), FILTER_VALIDATE_BOOL)) {
            $value .= '; preload';
        }
        return $value;
    }

    private static function httpsTarget(): ?string
    {
        $configured = trim((string) Config::get('app.base_url', ''));
        if ($configured !== '') {
            $parts = parse_url($configured);
            if (is_array($parts) && isset($parts['host'])) {
                $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
                $query = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_QUERY);
                $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
                return 'https://' . $parts['host'] . $port . ($path !== '' ? $path : '/') . ($query !== '' ? '?' . $query : '');
            }
        }

        $host = TrustedHostResolver::trustedHost();
        if ($host === null) {
            return null;
        }
        return 'https://' . $host . (string) ($_SERVER['REQUEST_URI'] ?? '/');
    }

    private static function isTrustedProxy(): bool
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if ($remote === '') {
            return false;
        }
        $trusted = array_filter(array_map('trim', explode(',', (string) Config::get('security.trusted_proxies', ''))));
        return in_array($remote, $trusted, true);
    }
}
