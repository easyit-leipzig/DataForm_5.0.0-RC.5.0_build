-- DataForm 5.0.0-RC.5.build.0011
CREATE TABLE IF NOT EXISTS password_action_status (
  user_id BIGINT UNSIGNED NOT NULL,
  status ENUM('open','reminded','processed','forced') NOT NULL DEFAULT 'open',
  last_reminded_at DATETIME NULL,
  processed_at DATETIME NULL,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  KEY idx_password_action_status (status, updated_at),
  CONSTRAINT fk_password_action_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_password_action_admin FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
