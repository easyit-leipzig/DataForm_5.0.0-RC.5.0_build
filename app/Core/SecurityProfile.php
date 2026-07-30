<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class SecurityProfile
{
    private const LEVELS = [
        'basic' => [
            'label' => 'Basis',
            'session_idle_timeout' => 3600,
            'session_absolute_timeout' => 43200,
            'trusted_device_days' => 30,
            'password_min_length' => 12,
            'password_max_age_days' => 365,
            'password_warning_days' => 21,
            'password_history_count' => 3,
        ],
        'standard' => [
            'label' => 'Standard',
            'session_idle_timeout' => 1800,
            'session_absolute_timeout' => 28800,
            'trusted_device_days' => 30,
            'password_min_length' => 12,
            'password_max_age_days' => 180,
            'password_warning_days' => 14,
            'password_history_count' => 5,
        ],
        'enhanced' => [
            'label' => 'Erhöht',
            'session_idle_timeout' => 900,
            'session_absolute_timeout' => 14400,
            'trusted_device_days' => 14,
            'password_min_length' => 14,
            'password_max_age_days' => 90,
            'password_warning_days' => 14,
            'password_history_count' => 8,
        ],
        'critical' => [
            'label' => 'Kritisch',
            'session_idle_timeout' => 600,
            'session_absolute_timeout' => 7200,
            'trusted_device_days' => 0,
            'password_min_length' => 16,
            'password_max_age_days' => 60,
            'password_warning_days' => 10,
            'password_history_count' => 12,
        ],
    ];

    public static function normalize(string $level): string
    {
        return array_key_exists($level, self::LEVELS) ? $level : 'standard';
    }

    public static function all(): array
    {
        return self::LEVELS;
    }

    public static function forLevel(string $level): array
    {
        return self::LEVELS[self::normalize($level)];
    }

    public static function effective(string $level): array
    {
        $profile = self::forLevel($level);
        return [
            'level' => self::normalize($level),
            'label' => $profile['label'],
            'session_idle_timeout' => min(SecurityPolicy::get('session_idle_timeout'), $profile['session_idle_timeout']),
            'session_absolute_timeout' => min(SecurityPolicy::get('session_absolute_timeout'), $profile['session_absolute_timeout']),
            'trusted_device_days' => $profile['trusted_device_days'] === 0
                ? 0
                : min(SecurityPolicy::get('trusted_device_days'), $profile['trusted_device_days']),
            'password_min_length' => max(SecurityPolicy::get('password_min_length'), $profile['password_min_length']),
            'password_max_age_days' => $profile['password_max_age_days'],
            'password_warning_days' => max(SecurityPolicy::get('password_warning_days'), $profile['password_warning_days']),
            'password_history_count' => $profile['password_history_count'],
        ];
    }
}
