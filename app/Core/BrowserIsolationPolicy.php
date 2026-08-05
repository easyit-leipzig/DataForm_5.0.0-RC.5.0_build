<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class BrowserIsolationPolicy
{
    /** @return array<string,string> */
    public static function headers(): array
    {
        return [
            'Cross-Origin-Opener-Policy' => self::openerPolicy(),
            'Cross-Origin-Resource-Policy' => self::resourcePolicy(),
            'Origin-Agent-Cluster' => '?1',
            'X-Permitted-Cross-Domain-Policies' => 'none',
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

    public static function openerPolicy(): string
    {
        $value = strtolower(trim((string) Config::get('security.cross_origin_opener_policy', 'same-origin-allow-popups')));
        return in_array($value, ['unsafe-none', 'same-origin-allow-popups', 'same-origin'], true)
            ? $value
            : 'same-origin-allow-popups';
    }

    public static function resourcePolicy(): string
    {
        $value = strtolower(trim((string) Config::get('security.cross_origin_resource_policy', 'same-origin')));
        return in_array($value, ['cross-origin', 'same-site', 'same-origin'], true)
            ? $value
            : 'same-origin';
    }
}
