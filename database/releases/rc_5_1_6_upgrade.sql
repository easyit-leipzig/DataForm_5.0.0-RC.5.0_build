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
 CONSTRAINT fk_user_trusted_devices_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 UNIQUE KEY uq_user_trusted_devices_selector (selector),
 INDEX idx_user_trusted_devices_active (user_id, revoked_at, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
