<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use PDO;

final class Auth
{
    private static ?string $lastFailureReason = null;

    public static function attempt(string $username, string $password): bool
    {
        self::$lastFailureReason = null;
        $username = trim($username);
        if ($username === '' || $password === '') {
            self::$lastFailureReason = 'invalid';
            return false;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id, username, password_hash, role, active, failed_login_attempts, locked_until, totp_enabled
             FROM users WHERE username = :username LIMIT 1'
        );
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Nach außen wird nicht offengelegt, ob ein Benutzername existiert.
        if (!is_array($user)) {
            password_verify($password, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
            self::$lastFailureReason = 'invalid';
            return false;
        }

        if ((int)$user['active'] !== 1) {
            self::$lastFailureReason = 'inactive';
            return false;
        }

        $lockedUntil = isset($user['locked_until']) && $user['locked_until'] !== null
            ? strtotime((string)$user['locked_until'])
            : false;
        if ($lockedUntil !== false && $lockedUntil > time()) {
            self::$lastFailureReason = 'locked';
            return false;
        }

        if (!password_verify($password, (string)$user['password_hash'])) {
            self::registerFailure((int)$user['id'], (int)($user['failed_login_attempts'] ?? 0));
            self::$lastFailureReason = 'invalid';
            return false;
        }

        $reset = $pdo->prepare(
            'UPDATE users
             SET failed_login_attempts = 0, locked_until = NULL, last_failed_login_at = NULL, last_login_at = NOW()
             WHERE id = :id'
        );
        $reset->execute(['id' => (int)$user['id']]);

        if ((int)($user['totp_enabled'] ?? 0) === 1 && !TrustedDevice::validForUser((int)$user['id'])) {
            Session::set('auth_2fa_pending', ['id'=>(int)$user['id'],'username'=>(string)$user['username']]);
            self::$lastFailureReason = 'two_factor';
            return true;
        }
        self::completeLogin($user);
        return true;
    }


    public static function completeLogin(array $user): void
    {
        Session::regenerate();
        Session::set('auth_user', [
            'id' => (int)$user['id'],
            'username' => (string)$user['username'],
            'role' => self::normalizeRole((string)$user['role']),
        ]);
        Session::set('last_activity', time());
        SessionRegistry::open((int)$user['id']);
    }

    public static function failureReason(): ?string
    {
        return self::$lastFailureReason;
    }

    private static function registerFailure(int $userId, int $currentAttempts): void
    {
        $maximumAttempts = max(1, (int)Config::get('security.max_login_attempts', 5));
        $lockoutSeconds = max(60, (int)Config::get('security.login_lockout_seconds', 900));
        $attempts = $currentAttempts + 1;
        $lockedUntil = $attempts >= $maximumAttempts
            ? date('Y-m-d H:i:s', time() + $lockoutSeconds)
            : null;

        $stmt = Database::connection()->prepare(
            'UPDATE users
             SET failed_login_attempts = :attempts,
                 last_failed_login_at = NOW(),
                 locked_until = :locked_until
             WHERE id = :id'
        );
        $stmt->execute([
            'attempts' => $attempts >= $maximumAttempts ? 0 : $attempts,
            'locked_until' => $lockedUntil,
            'id' => $userId,
        ]);
    }

    public static function check(): bool
    {
        $user = Session::get('auth_user');
        if (!is_array($user) || empty($user['id'])) {
            return false;
        }

        $timeout = (int)Config::get('security.session_timeout', 1800);
        $lastActivity = (int)Session::get('last_activity', 0);
        if ($timeout > 0 && $lastActivity > 0 && time() - $lastActivity > $timeout) {
            self::logout();
            Session::set('auth_error', 'Die Sitzung ist abgelaufen. Bitte melden Sie sich erneut an.');
            return false;
        }
        if (!SessionRegistry::validAndTouch((int)$user['id'])) {
            self::logout();
            Session::set('auth_error', 'Diese Sitzung wurde beendet. Bitte melden Sie sich erneut an.');
            return false;
        }
        Session::set('last_activity', time());
        return true;
    }

    public static function user(): ?array
    {
        return self::check() ? Session::get('auth_user') : null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user === null ? null : (int)$user['id'];
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user === null ? null : (string)$user['role'];
    }

    public static function logout(): void
    {
        SessionRegistry::closeCurrent();
        Session::remove('auth_user');
        Session::remove('last_activity');
        Session::remove('_csrf');
        Session::remove('auth_2fa_pending');
        Session::regenerate();
    }

    public static function canAccess(string $method, string $path): bool
    {
        $role = self::role();
        if ($role === 'admin') return true;
        if ($role === 'viewer') return strtoupper($method) === 'GET';
        if ($role === 'editor') {
            if (strtoupper($method) === 'GET') return true;
            foreach (['/admin/forms/submit','/admin/forms/update-record','/admin/forms/delete-record'] as $allowed) {
                if ($path === $allowed) return true;
            }
        }
        return false;
    }

    private static function normalizeRole(string $role): string
    {
        return in_array($role, ['admin', 'editor', 'viewer'], true) ? $role : 'viewer';
    }
}
