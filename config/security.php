<?php
declare(strict_types=1);
use EasyDidak\Core\Config;
return [
    'session_timeout' => (int)Config::env('SESSION_TIMEOUT', 1800),
    'max_login_attempts' => (int)Config::env('MAX_LOGIN_ATTEMPTS', 5),
    'login_lockout_seconds' => (int)Config::env('LOGIN_LOCKOUT_SECONDS', 900),
    'password_min_length' => (int)Config::env('PASSWORD_MIN_LENGTH', 12),
    'audit_enabled' => filter_var(Config::env('AUDIT_ENABLED', 'true'), FILTER_VALIDATE_BOOL),
];
