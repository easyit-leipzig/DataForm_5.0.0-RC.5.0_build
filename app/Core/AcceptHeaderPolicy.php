<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class AcceptHeaderPolicy
{
    /** @return array{status:int,message:string}|null */
    public static function violation(?string $path = null, ?string $accept = null): ?array
    {
        $path = $path ?? (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $accept = trim($accept ?? (string)($_SERVER['HTTP_ACCEPT'] ?? ''));
        if ($accept === '' || $accept === '*/*') return null;
        $expected = self::expectedType($path);
        if ($expected === null) return null;
        foreach (explode(',', strtolower($accept)) as $range) {
            $type = trim(explode(';', $range, 2)[0]);
            if ($type === '*/*' || $type === $expected) return null;
            [$major] = explode('/', $expected, 2);
            if ($type === $major . '/*') return null;
            if ($expected === 'text/html' && $type === 'application/xhtml+xml') return null;
        }
        return ['status' => 406, 'message' => 'Das angeforderte Antwortformat wird für diesen Endpunkt nicht angeboten.'];
    }

    public static function enforce(): void
    {
        $v = self::violation();
        if ($v === null) return;
        if (!headers_sent()) {
            http_response_code($v['status']);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
        }
        echo $v['message'];
        exit;
    }

    public static function expectedType(string $path): ?string
    {
        $path = strtolower((string)parse_url($path, PHP_URL_PATH));
        if (str_ends_with($path, '.json')) return 'application/json';
        if (str_ends_with($path, '.csv')) return 'text/csv';
        if (str_ends_with($path, '.txt')) return 'text/plain';
        if (preg_match('~\.(?:css|js|png|jpe?g|gif|svg|ico|webp|woff2?|ttf|map)$~', $path) === 1) return null;
        return 'text/html';
    }
}
