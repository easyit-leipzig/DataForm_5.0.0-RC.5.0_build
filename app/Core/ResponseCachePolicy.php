<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class ResponseCachePolicy
{
    /** @return array<string,string> */
    public static function headers(?string $method = null, ?string $path = null): array
    {
        $method = strtoupper(trim($method ?? (string)($_SERVER['REQUEST_METHOD'] ?? 'GET')));
        $path = self::normalizePath($path ?? (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));

        if (!in_array($method, ['GET', 'HEAD'], true) || self::isSensitivePath($path)) {
            return [
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ];
        }

        if (self::isStaticAsset($path)) {
            $maxAge = self::staticMaxAge();
            return [
                'Cache-Control' => 'public, max-age=' . $maxAge,
                'Vary' => 'Accept-Encoding',
            ];
        }

        return [
            'Cache-Control' => 'private, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];
    }

    public static function enforce(): void
    {
        if (headers_sent()) {
            return;
        }
        foreach (self::headers() as $name => $value) {
            header($name . ': ' . $value, true);
        }
    }

    public static function isSensitivePath(string $path): bool
    {
        foreach (self::sensitivePrefixes() as $prefix) {
            if ($path === $prefix || str_starts_with($path, rtrim($prefix, '/') . '/')) {
                return true;
            }
        }
        return false;
    }

    /** @return list<string> */
    public static function sensitivePrefixes(): array
    {
        $raw = (string)Config::get('security.cache_sensitive_prefixes', '/login,/logout,/account,/admin,/install,/health');
        $prefixes = [];
        foreach (explode(',', $raw) as $prefix) {
            $prefix = self::normalizePath(trim($prefix));
            if ($prefix !== '/') {
                $prefixes[$prefix] = true;
            }
        }
        return array_keys($prefixes);
    }

    public static function staticMaxAge(): int
    {
        return max(0, min(31536000, (int)Config::get('security.cache_static_max_age', 3600)));
    }

    private static function isStaticAsset(string $path): bool
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return in_array($extension, ['css','js','png','jpg','jpeg','gif','svg','webp','ico','woff','woff2'], true);
    }

    private static function normalizePath(string $path): string
    {
        $path = '/' . ltrim(str_replace('\\', '/', trim($path)), '/');
        $path = preg_replace('#/+#', '/', $path) ?: '/';
        return $path === '' ? '/' : $path;
    }
}
