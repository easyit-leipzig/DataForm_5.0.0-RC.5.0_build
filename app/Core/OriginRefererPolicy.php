<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class OriginRefererPolicy
{
    public static function enforce(): void
    {
        if (!self::enabled()) { return; }
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (!in_array($method, self::protectedMethods(), true)) { return; }

        $expected = self::expectedOrigin();
        if ($expected === '') { return; }
        $origin = self::normalizeOrigin((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin !== '') {
            if (!hash_equals($expected, $origin)) { self::reject(); }
            return;
        }
        $referer = self::normalizeOrigin((string)($_SERVER['HTTP_REFERER'] ?? ''));
        if ($referer !== '') {
            if (!hash_equals($expected, $referer)) { self::reject(); }
            return;
        }
        if (!self::allowMissing()) { self::reject(); }
    }

    public static function enabled(): bool
    { return (bool)Config::get('security.origin_referer_enabled', true); }

    public static function allowMissing(): bool
    { return (bool)Config::get('security.origin_referer_allow_missing', true); }

    /** @return list<string> */
    public static function protectedMethods(): array
    {
        $out=[];
        foreach (explode(',', strtoupper((string)Config::get('security.origin_referer_protected_methods','POST,PUT,PATCH,DELETE'))) as $m) {
            $m=trim($m); if (in_array($m,['POST','PUT','PATCH','DELETE'],true)) $out[$m]=true;
        }
        return array_keys($out) ?: ['POST','PUT','PATCH','DELETE'];
    }

    public static function normalizeOrigin(string $value): string
    {
        $value=trim($value);
        if ($value==='' || strlen($value)>2048 || preg_match('/[\x00-\x1F\x7F]/',$value)) return '';
        $parts=parse_url($value);
        if (!is_array($parts) || !isset($parts['scheme'],$parts['host'])) return '';
        $scheme=strtolower((string)$parts['scheme']);
        if (!in_array($scheme,['http','https'],true)) return '';
        if (isset($parts['user']) || isset($parts['pass'])) return '';
        $host=strtolower(rtrim((string)$parts['host'],'.'));
        if ($host==='') return '';
        $port=isset($parts['port'])?(int)$parts['port']:null;
        $default=($scheme==='http'&&$port===80)||($scheme==='https'&&$port===443);
        return $scheme.'://'.$host.($port!==null&&!$default?':'.$port:'');
    }

    public static function expectedOrigin(): string
    {
        $scheme = HttpsPolicy::isSecureRequest() ? 'https' : 'http';
        $host = TrustedHostResolver::resolve();
        if (!is_array($host) || ($host['host'] ?? '') === '') return '';
        $port = (int)($host['port'] ?? 0);
        $default = ($scheme==='http'&&$port===80)||($scheme==='https'&&$port===443)||$port===0;
        return $scheme.'://'.$host['host'].($default?'':':'.$port);
    }

    private static function reject(): never
    {
        if (!headers_sent()) { http_response_code(403); header('Content-Type: text/plain; charset=UTF-8'); header('Cache-Control: no-store'); header('Vary: Origin, Referer', false); }
        echo 'Origin oder Referer ist für diese schreibende Anfrage nicht zulässig.'; exit;
    }
}
