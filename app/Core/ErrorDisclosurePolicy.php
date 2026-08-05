<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class ErrorDisclosurePolicy
{
    private const SECRET_KEYS = ['password','passwd','secret','token','api_key','apikey','authorization','cookie','session','csrf'];

    public static function applyRuntimeSettings(): void
    {
        $debug = (bool) Config::get('app.debug', false);
        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('display_startup_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('html_errors', '0');
        ini_set('expose_php', '0');
    }

    public static function requestId(): string
    {
        return RequestIdPolicy::current();
    }

    public static function redact(array $context): array
    {
        $out = [];
        foreach ($context as $key => $value) {
            $name = strtolower((string)$key);
            $secret = false;
            foreach (self::SECRET_KEYS as $needle) {
                if (str_contains($name, $needle)) { $secret = true; break; }
            }
            if ($secret) {
                $out[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $out[$key] = self::redact($value);
            } else {
                $out[$key] = $value;
            }
        }
        return $out;
    }
}
