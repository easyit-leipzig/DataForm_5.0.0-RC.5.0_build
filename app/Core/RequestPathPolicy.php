<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class RequestPathPolicy
{
    public static function isValid(?string $requestUri = null): bool
    {
        $requestUri ??= (string)($_SERVER['REQUEST_URI'] ?? '/');
        if ($requestUri === '' || strlen($requestUri) > self::maxLength()) {
            return false;
        }
        if (preg_match('/[\x00-\x1f\x7f\\\\]/', $requestUri) === 1) {
            return false;
        }
        if (preg_match('/%(?![0-9A-Fa-f]{2})/', $requestUri) === 1) {
            return false;
        }
        $path = (string)(parse_url($requestUri, PHP_URL_PATH) ?? '');
        if ($path === '' || $path[0] !== '/') {
            return false;
        }
        $decoded = rawurldecode($path);
        if (str_contains($decoded, "\0") || preg_match('#(?:^|/)(?:\.|\.\.)(?:/|$)#', $decoded) === 1) {
            return false;
        }
        if (str_contains($decoded, '//')) {
            return false;
        }
        return true;
    }

    public static function maxLength(): int
    {
        $value = (int)Config::get('security.request_uri_max_length', 4096);
        return max(256, min(16384, $value));
    }

    public static function enforce(): void
    {
        if (self::isValid()) {
            return;
        }
        if (!headers_sent()) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
        }
        echo 'Ungültiger Anfragepfad.';
        exit;
    }
}
