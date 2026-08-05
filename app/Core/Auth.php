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
            'SELECT id, username, password_hash, role, active, failed_login_attempts, locked_until, totp_enabled, security_level, password_expires_at, force_password_change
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
        $state = PasswordPolicy::expiryState($user['password_expires_at'] ?? null, (string)($user['security_level'] ?? 'standard'));
        if ($state === 'expired') {
            try {
                PasswordPolicy::reopenPasswordAction(
                    $pdo,
                    (int)$user['id'],
                    'open',
                    'system_password_expired',
                    'Systemseitig erneut geöffnet: Das Passwort ist abgelaufen.',
                    null
                );
            } catch (\Throwable) {
                // Vor den Maßnahmenmigrationen bleibt die Anmeldung möglich.
            }
        }
        if ((int)($user['force_password_change'] ?? 0) === 1 || $state === 'expired') { Session::set('password_change_required', true); }
        elseif ($state === 'warning') { Session::set('password_expiry_warning', (string)$user['password_expires_at']); }
        return true;
    }


    public static function completeLogin(array $user): void
    {
        Session::regenerate();
        Session::set('auth_user', [
            'id' => (int)$user['id'],
            'username' => (string)$user['username'],
            'role' => self::normalizeRole((string)$user['role']),
            'security_level' => SecurityProfile::normalize((string)($user['security_level'] ?? 'standard')),
        ]);
        Session::set('last_activity', time());
        Session::set('session_started_at', time());
        Session::set('session_regenerated_at', time());
        SessionIntegrity::bindCurrentRequest();
        SessionRegistry::open((int)$user['id']);
        try {
            $stmt = Database::connection()->prepare('SELECT password_expires_at, force_password_change, security_level FROM users WHERE id=:id LIMIT 1');
            $stmt->execute(['id'=>(int)$user['id']]);
            $passwordState = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $level = (string)($passwordState['security_level'] ?? $user['security_level'] ?? 'standard');
            $state = PasswordPolicy::expiryState($passwordState['password_expires_at'] ?? null, $level);
            if ($state === 'expired') {
                try {
                    PasswordPolicy::reopenPasswordAction(
                        Database::connection(),
                        (int)$user['id'],
                        'open',
                        'system_password_expired',
                        'Systemseitig erneut geöffnet: Das Passwort ist abgelaufen.',
                        null
                    );
                } catch (\Throwable) {
                    // Vor den Maßnahmenmigrationen bleibt die Anmeldung rückwärtskompatibel.
                }
            }
            if ((int)($passwordState['force_password_change'] ?? 0) === 1 || $state === 'expired') {
                Session::set('password_change_required', true);
            } elseif ($state === 'warning') {
                Session::set('password_expiry_warning', (string)$passwordState['password_expires_at']);
            }
        } catch (\Throwable) {
            // Vor der Migration bleibt die Anmeldung rückwärtskompatibel.
        }
    }

    public static function failureReason(): ?string
    {
        return self::$lastFailureReason;
    }

    private static function registerFailure(int $userId, int $currentAttempts): void
    {
        $maximumAttempts = max(1, SecurityPolicy::get('max_login_attempts'));
        $lockoutSeconds = max(60, SecurityPolicy::get('login_lockout_seconds'));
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

        if (!SessionIntegrity::validateCurrentRequest()) {
            self::logout();
            Session::set('auth_error', 'Die Sitzungsintegrität konnte nicht bestätigt werden. Bitte melden Sie sich erneut an.');
            return false;
        }

        $profile = SecurityProfile::effective((string)($user['security_level'] ?? 'standard'));
        $timeout = (int)$profile['session_idle_timeout'];
        $lastActivity = (int)Session::get('last_activity', 0);
        if ($timeout > 0 && $lastActivity > 0 && time() - $lastActivity > $timeout) {
            self::logout();
            Session::set('auth_error', 'Die Sitzung ist abgelaufen. Bitte melden Sie sich erneut an.');
            return false;
        }
        $started=(int)Session::get('session_started_at',0);
        $absolute=(int)$profile['session_absolute_timeout'];
        if($started>0 && $absolute>0 && time()-$started>$absolute){
            self::logout();
            Session::set('auth_error','Die maximale Sitzungsdauer wurde erreicht. Bitte melden Sie sich erneut an.');
            return false;
        }
        $regen=(int)Session::get('session_regenerated_at',0);
        if($regen===0 || time()-$regen>=SecurityPolicy::get('session_regenerate_interval')){Session::regenerate();Session::set('session_regenerated_at',time());}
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

    public static function requiresTwoFactorSetup(): bool
    {
        $user = Session::get('auth_user');
        if (!is_array($user) || empty($user['id'])) return false;
        $role = self::normalizeRole((string)($user['role'] ?? 'viewer'));
        try {
            $stmt = Database::connection()->prepare('SELECT totp_enabled, force_2fa, security_level FROM users WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => (int)$user['id']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $required = (int)($row['force_2fa'] ?? 0) === 1
                || in_array((string)($row['security_level'] ?? 'standard'), ['enhanced','critical'], true)
                || ($role === 'admin' && SecurityPolicy::get('admin_2fa_required') === 1);
            return $required && (int)($row['totp_enabled'] ?? 0) !== 1;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function logout(): void
    {
        SessionRegistry::closeCurrent();
        Session::remove('auth_user');
        Session::remove('last_activity');
        Session::remove('session_started_at');
        Session::remove('session_regenerated_at');
        Session::remove('_csrf');
        Session::remove('auth_2fa_pending');
        Session::remove('password_change_required');
        Session::remove('password_expiry_warning');
        SessionIntegrity::clear();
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
