CREATE TABLE IF NOT EXISTS password_action_sync_runs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 trigger_type ENUM('manual','automatic','cli') NOT NULL,
 started_at DATETIME NOT NULL, finished_at DATETIME NOT NULL,
 status ENUM('success','failed') NOT NULL, eligible_count INT UNSIGNED NOT NULL DEFAULT 0, reopened_count INT UNSIGNED NOT NULL DEFAULT 0,
 performed_by BIGINT UNSIGNED NULL, error_message VARCHAR(1000) NULL,
 INDEX idx_password_action_sync_runs_finished (finished_at),
 CONSTRAINT fk_password_action_sync_runs_user FOREIGN KEY (performed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO security_settings(setting_key,setting_value,updated_at) VALUES
('password_action_sync_enabled','0',NOW()),('password_action_sync_interval_minutes','60',NOW())
ON DUPLICATE KEY UPDATE setting_key=VALUES(setting_key);
