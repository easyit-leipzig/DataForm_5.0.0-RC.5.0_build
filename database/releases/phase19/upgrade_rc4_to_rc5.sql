-- DataForm 5.0.0-RC.5.build.0124
-- Upgrade RC.4 -> RC.5 Phase 19
-- Idempotent: kann nach einem kontrollierten Rollback erneut ausgeführt werden.
SET NAMES utf8mb4;

ALTER TABLE users MODIFY role ENUM('admin','editor','viewer') NOT NULL DEFAULT 'viewer';
ALTER TABLE users ADD COLUMN IF NOT EXISTS security_level VARCHAR(20) NOT NULL DEFAULT 'standard' AFTER role;
ALTER TABLE users ADD COLUMN IF NOT EXISTS force_2fa TINYINT(1) NOT NULL DEFAULT 0 AFTER active;
ALTER TABLE users ADD COLUMN IF NOT EXISTS failed_login_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER force_2fa;
ALTER TABLE users ADD COLUMN IF NOT EXISTS locked_until DATETIME NULL AFTER failed_login_attempts;
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_failed_login_at DATETIME NULL AFTER locked_until;
ALTER TABLE users ADD COLUMN IF NOT EXISTS password_changed_at DATETIME NULL AFTER last_failed_login_at;
ALTER TABLE users ADD COLUMN IF NOT EXISTS password_expires_at DATETIME NULL AFTER password_changed_at;
ALTER TABLE users ADD COLUMN IF NOT EXISTS force_password_change TINYINT(1) NOT NULL DEFAULT 0 AFTER password_expires_at;
ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER force_password_change;
ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_secret VARCHAR(128) NULL AFTER totp_enabled;
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login_at DATETIME NULL AFTER totp_secret;
ALTER TABLE users ADD COLUMN IF NOT EXISTS updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

CREATE TABLE IF NOT EXISTS password_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_password_history_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_password_history_user_changed(user_id,changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_backup_codes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 code_hash VARCHAR(255) NOT NULL,
 used_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_user_backup_codes_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_user_backup_codes_user_unused(user_id,used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_trusted_devices (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 selector CHAR(24) NOT NULL,
 token_hash CHAR(64) NOT NULL,
 device_label VARCHAR(120) NOT NULL,
 ip_address VARCHAR(45) NULL,
 user_agent VARCHAR(500) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 last_used_at DATETIME NULL,
 expires_at DATETIME NOT NULL,
 revoked_at DATETIME NULL,
 CONSTRAINT fk_user_trusted_devices_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 UNIQUE KEY uq_user_trusted_devices_selector(selector),
 INDEX idx_user_trusted_devices_active(user_id,revoked_at,expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_sessions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 token_hash CHAR(64) NOT NULL,
 ip_address VARCHAR(45) NULL,
 user_agent VARCHAR(500) NULL,
 created_at DATETIME NOT NULL,
 last_activity_at DATETIME NOT NULL,
 expires_at DATETIME NOT NULL,
 revoked_at DATETIME NULL,
 UNIQUE KEY uq_user_sessions_token(token_hash),
 KEY idx_user_sessions_active(user_id,revoked_at,expires_at),
 CONSTRAINT fk_user_sessions_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id INT UNSIGNED NULL,
 username VARCHAR(100) NULL,
 role VARCHAR(30) NULL,
 action VARCHAR(100) NOT NULL,
 route VARCHAR(255) NOT NULL,
 http_method VARCHAR(10) NOT NULL,
 status VARCHAR(30) NOT NULL,
 ip_address VARCHAR(45) NULL,
 user_agent VARCHAR(500) NULL,
 details_json LONGTEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 KEY idx_audit_created_at (created_at),
 KEY idx_audit_user_id (user_id),
 KEY idx_audit_route (route),
 KEY idx_audit_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dataform_schema_baselines (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 baseline_key VARCHAR(100) NOT NULL,
 product_version VARCHAR(50) NOT NULL,
 schema_sha256 CHAR(64) NOT NULL,
 source_path VARCHAR(255) NOT NULL,
 installed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uq_schema_baseline_key (baseline_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_action_status (
 user_id INT UNSIGNED NOT NULL,
 status ENUM('open','reminded','processed','forced') NOT NULL DEFAULT 'open',
 last_reminded_at DATETIME NULL,
 processed_at DATETIME NULL,
 note VARCHAR(1000) NULL,
 updated_by INT UNSIGNED NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (user_id),
 KEY idx_password_action_status (status,updated_at),
 CONSTRAINT fk_password_action_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_password_action_admin FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_action_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id INT UNSIGNED NOT NULL,
 action_status ENUM('open','reminded','processed','forced') NOT NULL,
 action_type VARCHAR(50) NOT NULL,
 note VARCHAR(1000) NULL,
 performed_by INT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id),
 KEY idx_password_action_history_user(user_id,created_at),
 KEY idx_password_action_history_status(action_status,created_at),
 CONSTRAINT fk_password_action_history_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_password_action_history_admin FOREIGN KEY(performed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO app_settings(setting_key,setting_value) VALUES
('schema_baseline','phase19-clean'),
('database_release','5.0.0-RC.5.build.0124')
ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_at=CURRENT_TIMESTAMP;
