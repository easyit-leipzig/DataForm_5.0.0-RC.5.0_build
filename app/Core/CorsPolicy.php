<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class CorsPolicy
{
    /** @return array<string,string> */
    public static function headers(?string $origin = null): array
    {
        if (!self::enabled()) {
            return [];
        }
        $origin = trim($origin ?? (string)($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin === '' || !self::isAllowedOrigin($origin)) {
            return [];
        }
        $headers = [
            'Access-Control-Allow-Origin' => $origin,
            'Vary' => 'Origin',
            'Access-Control-Allow-Methods' => implode(', ', self::allowedMethods()),
            'Access-Control-Allow-Headers' => implode(', ', self::allowedHeaders()),
            'Access-Control-Max-Age' => (string)self::maxAge(),
        ];
        if (self::allowCredentials()) {
            $headers['Access-Control-Allow-Credentials'] = 'true';
        }
        return $headers;
    }

    public static function enforce(): void
    {
        if (headers_sent() || !self::enabled()) {
            return;
        }
        $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin !== '' && !self::isAllowedOrigin($origin)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Cross-Origin-Anfrage nicht erlaubt.';
            exit;
        }
        foreach (self::headers($origin) as $name => $value) {
            header($name . ': ' . $value, true);
        }
        if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    public static function enabled(): bool
    {
        return (bool)Config::get('security.cors_enabled', false);
    }

    public static function isAllowedOrigin(string $origin): bool
    {
        if (!preg_match('#^https?://[A-Za-z0-9.-]+(?::[1-9][0-9]{0,4})?$#', $origin)) {
            return false;
        }
        return in_array(strtolower($origin), self::allowedOrigins(), true);
    }

    /** @return list<string> */
    public static function allowedOrigins(): array
    {
        $items = [];
        foreach (explode(',', (string)Config::get('security.cors_allowed_origins', '')) as $origin) {
            $origin = strtolower(rtrim(trim($origin), '/'));
            if ($origin !== '' && $origin !== '*') {
                $items[$origin] = true;
            }
        }
        return array_keys($items);
    }

    /** @return list<string> */
    public static function allowedMethods(): array
    {
        $allowed = [];
        foreach (explode(',', strtoupper((string)Config::get('security.cors_allowed_methods', 'GET,POST,HEAD,OPTIONS'))) as $method) {
            $method = trim($method);
            if (in_array($method, ['GET','POST','PUT','PATCH','DELETE','HEAD','OPTIONS'], true)) {
                $allowed[$method] = true;
            }
        }
        return array_keys($allowed) ?: ['GET','POST','HEAD','OPTIONS'];
    }

    /** @return list<string> */
    public static function allowedHeaders(): array
    {
        $allowed = [];
        foreach (explode(',', (string)Config::get('security.cors_allowed_headers', 'Content-Type,X-Requested-With,X-CSRF-Token')) as $header) {
            $header = trim($header);
            if ($header !== '' && preg_match('/^[A-Za-z0-9-]+$/', $header)) {
                $allowed[$header] = true;
            }
        }
        return array_keys($allowed);
    }

    public static function allowCredentials(): bool
    {
        return (bool)Config::get('security.cors_allow_credentials', false);
    }

    public static function maxAge(): int
    {
        return max(0, min(86400, (int)Config::get('security.cors_max_age', 600)));
    }
}
