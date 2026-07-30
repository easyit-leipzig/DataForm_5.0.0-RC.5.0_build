SET NAMES utf8mb4;
ALTER TABLE users ADD COLUMN IF NOT EXISTS password_expires_at DATETIME NULL AFTER password_changed_at;
ALTER TABLE users ADD COLUMN IF NOT EXISTS force_password_change TINYINT(1) NOT NULL DEFAULT 0 AFTER password_expires_at;
CREATE TABLE IF NOT EXISTS password_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_password_history_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_password_history_user_changed(user_id,changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
UPDATE users SET password_changed_at=COALESCE(password_changed_at,NOW()), password_expires_at=COALESCE(password_expires_at,DATE_ADD(NOW(),INTERVAL CASE security_level WHEN 'critical' THEN 60 WHEN 'enhanced' THEN 90 WHEN 'basic' THEN 365 ELSE 180 END DAY));
