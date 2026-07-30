-- DataForm 5.0.0-RC.5.build.0012
ALTER TABLE password_action_status ADD COLUMN IF NOT EXISTS note VARCHAR(1000) NULL AFTER processed_at;
CREATE TABLE IF NOT EXISTS password_action_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id BIGINT UNSIGNED NOT NULL,
 action_status ENUM('open','reminded','processed','forced') NOT NULL, action_type VARCHAR(50) NOT NULL,
 note VARCHAR(1000) NULL, performed_by BIGINT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id), KEY idx_password_action_history_user(user_id,created_at), KEY idx_password_action_history_status(action_status,created_at),
 CONSTRAINT fk_password_action_history_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_password_action_history_admin FOREIGN KEY(performed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
