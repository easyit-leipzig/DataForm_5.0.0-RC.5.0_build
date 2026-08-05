<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class FetchMetadataPolicy
{
    public static function enforce(): void
    {
        if (!self::enabled()) {
            return;
        }

        $site = self::site();
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        // Browser ohne Fetch-Metadata-Unterstützung bleiben kompatibel.
        if ($site === '' || in_array($site, ['same-origin', 'same-site', 'none'], true)) {
            return;
        }

        if ($site === 'cross-site' && in_array($method, self::protectedMethods(), true)) {
            self::reject();
        }
    }

    public static function enabled(): bool
    {
        return (bool)Config::get('security.fetch_metadata_enabled', true);
    }

    public static function site(?string $value = null): string
    {
        $site = strtolower(trim($value ?? (string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')));
        return in_array($site, ['same-origin', 'same-site', 'cross-site', 'none'], true) ? $site : '';
    }

    /** @return list<string> */
    public static function protectedMethods(): array
    {
        $methods = [];
        foreach (explode(',', strtoupper((string)Config::get('security.fetch_metadata_protected_methods', 'POST,PUT,PATCH,DELETE'))) as $method) {
            $method = trim($method);
            if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                $methods[$method] = true;
            }
        }
        return array_keys($methods) ?: ['POST', 'PUT', 'PATCH', 'DELETE'];
    }

    private static function reject(): never
    {
        if (!headers_sent()) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Vary: Sec-Fetch-Site', false);
        }
        echo 'Cross-Site-Anfrage wurde durch die Fetch-Metadata-Richtlinie blockiert.';
        exit;
    }
}
