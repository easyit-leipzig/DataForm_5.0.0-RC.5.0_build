CREATE TABLE IF NOT EXISTS security_settings (
 setting_key VARCHAR(100) PRIMARY KEY,
 setting_value VARCHAR(255) NOT NULL,
 updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO security_settings(setting_key,setting_value,updated_at) VALUES
('session_idle_timeout','1800',NOW()),('session_absolute_timeout','28800',NOW()),('session_regenerate_interval','900',NOW()),('session_cleanup_probability','5',NOW()),('session_retention_days','30',NOW()),('max_login_attempts','5',NOW()),('login_lockout_seconds','900',NOW()),('password_min_length','12',NOW()),('trusted_device_days','30',NOW()),('admin_2fa_required','0',NOW());
