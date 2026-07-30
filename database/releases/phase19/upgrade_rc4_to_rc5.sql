-- Upgrade RC.4 -> RC.5 Phase 19
SET NAMES utf8mb4;
ALTER TABLE users MODIFY role ENUM('admin','editor','viewer') NOT NULL DEFAULT 'viewer';
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login_at DATETIME NULL AFTER active;
ALTER TABLE users ADD COLUMN IF NOT EXISTS updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;
CREATE TABLE IF NOT EXISTS audit_logs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,user_id INT UNSIGNED NULL,username VARCHAR(100) NULL,role VARCHAR(30) NULL,
 action VARCHAR(100) NOT NULL,route VARCHAR(255) NOT NULL,http_method VARCHAR(10) NOT NULL,status VARCHAR(30) NOT NULL,
 ip_address VARCHAR(45) NULL,user_agent VARCHAR(500) NULL,details_json LONGTEXT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id),KEY idx_audit_created_at(created_at),KEY idx_audit_user_id(user_id),KEY idx_audit_route(route),KEY idx_audit_status(status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS dataform_schema_baselines (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,baseline_key VARCHAR(100) NOT NULL,product_version VARCHAR(50) NOT NULL,
 schema_sha256 CHAR(64) NOT NULL,source_path VARCHAR(255) NOT NULL,installed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id),UNIQUE KEY uq_schema_baseline_key(baseline_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO app_settings(setting_key,setting_value) VALUES
('schema_baseline','phase19-clean'),('database_release','4.0.0-RC.5.0-pre3')
ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_at=CURRENT_TIMESTAMP;
