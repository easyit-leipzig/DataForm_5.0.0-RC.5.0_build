<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use PDO;
use Throwable;

final class SecurityPolicy
{
    private const DEFAULTS = [
        'session_idle_timeout' => 1800,
        'session_absolute_timeout' => 28800,
        'session_regenerate_interval' => 900,
        'session_cleanup_probability' => 5,
        'session_retention_days' => 30,
        'max_login_attempts' => 5,
        'login_lockout_seconds' => 900,
        'password_min_length' => 12,
        'password_warning_days' => 14,
        'trusted_device_days' => 30,
        'admin_2fa_required' => 0,
    ];

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) return self::$cache;
        $values = self::DEFAULTS;
        $values['session_idle_timeout'] = (int)Config::get('security.session_timeout', $values['session_idle_timeout']);
        $values['max_login_attempts'] = (int)Config::get('security.max_login_attempts', $values['max_login_attempts']);
        $values['login_lockout_seconds'] = (int)Config::get('security.login_lockout_seconds', $values['login_lockout_seconds']);
        $values['password_min_length'] = (int)Config::get('security.password_min_length', $values['password_min_length']);
        try {
            $rows = Database::connection()->query('SELECT setting_key, setting_value FROM security_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ($rows as $key => $value) if (array_key_exists((string)$key, $values)) $values[(string)$key] = (int)$value;
        } catch (Throwable) {
            // Vor der Migration bleiben sichere Konfigurationswerte wirksam.
        }
        return self::$cache = $values;
    }

    public static function get(string $key): int
    {
        $all = self::all();
        return (int)($all[$key] ?? self::DEFAULTS[$key] ?? 0);
    }

    public static function update(array $input): void
    {
        $rules = [
            'session_idle_timeout' => [300, 86400],
            'session_absolute_timeout' => [900, 604800],
            'session_regenerate_interval' => [300, 7200],
            'session_cleanup_probability' => [0, 100],
            'session_retention_days' => [1, 365],
            'max_login_attempts' => [1, 20],
            'login_lockout_seconds' => [60, 86400],
            'password_min_length' => [10, 128],
            'password_warning_days' => [1, 90],
            'trusted_device_days' => [1, 365],
            'admin_2fa_required' => [0, 1],
        ];
        $pdo = Database::connection();
        $history = $pdo->prepare('INSERT INTO security_policy_history (changed_by,setting_key,old_value,new_value,changed_at) VALUES (:uid,:k,:old,:new,NOW())');
        $stmt = $pdo->prepare('INSERT INTO security_settings (setting_key, setting_value, updated_at) VALUES (:k,:v,NOW()) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_at=NOW()');
        foreach ($rules as $key => [$min, $max]) {
            $value = isset($input[$key]) ? (int)$input[$key] : self::get($key);
            $value = max($min, min($max, $value));
            $old = (string)self::get($key);
            if ($old !== (string)$value) {
                try { $history->execute(['uid'=>Auth::id(),'k'=>$key,'old'=>$old,'new'=>(string)$value]); } catch (\Throwable) {}
            }
            $stmt->execute(['k'=>$key,'v'=>(string)$value]);
        }
        self::$cache = null;
    }
}
