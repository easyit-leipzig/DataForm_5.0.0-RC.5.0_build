<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class SessionPolicy
{
    /**
     * Applies secure PHP session defaults before session_start().
     * The application remains usable over local HTTP while automatically
     * setting Secure cookies for verified HTTPS requests.
     */
    public static function configure(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');

        $sameSite = ucfirst(strtolower(trim((string) Config::get('session.same_site', 'Lax'))));
        if (!in_array($sameSite, ['Lax', 'Strict', 'None'], true)) {
            $sameSite = 'Lax';
        }

        $secure = filter_var(Config::get('session.secure', false), FILTER_VALIDATE_BOOL)
            || HttpsPolicy::isSecureRequest();

        // SameSite=None is accepted by modern browsers only together with Secure.
        if ($sameSite === 'None' && !$secure) {
            $sameSite = 'Lax';
        }

        $path = trim((string) Config::get('session.path', '/'));
        if ($path === '' || !str_starts_with($path, '/')) {
            $path = '/';
        }

        $domain = trim((string) Config::get('session.domain', ''));
        $lifetime = max(0, (int) Config::get('session.cookie_lifetime', 0));

        session_name(self::safeSessionName((string) Config::get('session.name', 'easy_didak_session')));
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => $path,
            'domain' => $domain,
            'secure' => $secure,
            'httponly' => true,
            'samesite' => $sameSite,
        ]);
    }

    private static function safeSessionName(string $name): string
    {
        $name = trim($name);
        return preg_match('/^[A-Za-z][A-Za-z0-9_]{2,63}$/', $name) === 1
            ? $name
            : 'easy_didak_session';
    }
}
