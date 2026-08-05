<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class SearchEnginePolicy
{
    /** @return list<string> */
    public static function sensitivePrefixes(): array
    {
        $raw = (string) Config::get('security.search_noindex_prefixes', '/login,/logout,/account,/admin,/install,/health');
        $items = array_values(array_filter(array_map('trim', explode(',', $raw)), static fn(string $v): bool => $v !== ''));
        return $items !== [] ? $items : ['/login', '/logout', '/account', '/admin', '/install', '/health'];
    }

    public static function headerForPath(string $path): string
    {
        foreach (self::sensitivePrefixes() as $prefix) {
            if ($path === $prefix || str_starts_with($path, rtrim($prefix, '/') . '/')) {
                return 'noindex, nofollow, noarchive, nosnippet';
            }
        }
        return 'index, follow';
    }

    public static function enforce(): void
    {
        if (headers_sent()) {
            return;
        }
        $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        header('X-Robots-Tag: ' . self::headerForPath($path), true);
    }
}
