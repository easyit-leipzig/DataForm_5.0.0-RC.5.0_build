-- DataForm/easyDidak 4.0.0-RC.5.0-pre3
-- Phase 19: konsolidiertes Clean-Schema
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE app_settings (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 setting_key VARCHAR(100) NOT NULL UNIQUE,
 setting_value TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(100) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','editor','viewer') NOT NULL DEFAULT 'viewer',
 security_level VARCHAR(20) NOT NULL DEFAULT 'standard',
 active TINYINT(1) NOT NULL DEFAULT 1,
 force_2fa TINYINT(1) NOT NULL DEFAULT 0,
 failed_login_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 locked_until DATETIME NULL,
 last_failed_login_at DATETIME NULL,
 password_changed_at DATETIME NULL,
 password_expires_at DATETIME NULL,
 force_password_change TINYINT(1) NOT NULL DEFAULT 0,
 totp_enabled TINYINT(1) NOT NULL DEFAULT 0,
 totp_secret VARCHAR(128) NULL,
 last_login_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 password_hash VARCHAR(255) NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_password_history_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_password_history_user_changed (user_id,changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_backup_codes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 code_hash VARCHAR(255) NOT NULL,
 used_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_user_backup_codes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_user_backup_codes_user_unused (user_id,used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_trusted_devices (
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
 INDEX idx_user_trusted_devices_active (user_id,revoked_at,expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_sessions (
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

CREATE TABLE dataform_forms (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 name VARCHAR(150) NOT NULL,
 table_name VARCHAR(64) NOT NULL,
 description TEXT NULL,
 form_title VARCHAR(200) NULL,
 submit_label VARCHAR(100) NOT NULL DEFAULT 'Speichern',
 success_message VARCHAR(500) NULL,
 records_per_page INT UNSIGNED NOT NULL DEFAULT 20,
 css_class VARCHAR(120) NULL,
 show_description TINYINT(1) NOT NULL DEFAULT 1,
 allow_create TINYINT(1) NOT NULL DEFAULT 1,
 allow_update TINYINT(1) NOT NULL DEFAULT 1,
 allow_delete TINYINT(1) NOT NULL DEFAULT 1,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id), UNIQUE KEY uq_dataform_forms_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE dataform_fields (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 form_id BIGINT UNSIGNED NOT NULL,
 column_name VARCHAR(64) NOT NULL,
 label VARCHAR(150) NOT NULL,
 widget_type VARCHAR(40) NOT NULL DEFAULT 'text',
 placeholder VARCHAR(255) NULL,
 help_text VARCHAR(500) NULL,
 is_required TINYINT(1) NOT NULL DEFAULT 0,
 is_visible TINYINT(1) NOT NULL DEFAULT 1,
 is_readonly TINYINT(1) NOT NULL DEFAULT 0,
 sort_order INT NOT NULL DEFAULT 0,
 relation_table VARCHAR(64) NULL,
 relation_value_column VARCHAR(64) NULL,
 relation_label_column VARCHAR(64) NULL,
 empty_option_label VARCHAR(150) NULL,
 junction_table VARCHAR(64) NULL,
 junction_local_column VARCHAR(64) NULL,
 junction_target_column VARCHAR(64) NULL,
 dependency_parent_field VARCHAR(64) NULL,
 dependency_filter_column VARCHAR(64) NULL,
 PRIMARY KEY (id), UNIQUE KEY uq_dataform_field (form_id,column_name), KEY idx_dataform_fields_form (form_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE dataform_relations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 name VARCHAR(150) NOT NULL,
 source_table VARCHAR(64) NOT NULL,
 source_field VARCHAR(64) NOT NULL,
 relation_type ENUM('one_to_one','one_to_many','many_to_many') NOT NULL,
 target_table VARCHAR(64) NOT NULL,
 target_value_column VARCHAR(64) NOT NULL,
 target_label_column VARCHAR(64) NOT NULL,
 junction_table VARCHAR(64) NULL,
 junction_source_column VARCHAR(64) NULL,
 junction_target_column VARCHAR(64) NULL,
 widget_type VARCHAR(40) NOT NULL DEFAULT 'select',
 empty_option_label VARCHAR(150) NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id), UNIQUE KEY uq_dataform_relation_name (name), KEY idx_relation_source (source_table,source_field), KEY idx_relation_target (target_table)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE dataform_migrations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 migration_key VARCHAR(190) NOT NULL,
 migration_name VARCHAR(255) NOT NULL,
 checksum CHAR(64) NOT NULL,
 batch_no INT UNSIGNED NOT NULL,
 status VARCHAR(20) NOT NULL,
 execution_ms INT UNSIGNED NOT NULL DEFAULT 0,
 error_message TEXT NULL,
 executed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id), UNIQUE KEY uq_dataform_migrations_key (migration_key), KEY idx_dataform_migrations_status (status), KEY idx_dataform_migrations_batch (batch_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE dataform_package_exports (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 package_id CHAR(32) NOT NULL, package_type VARCHAR(20) NOT NULL, package_version VARCHAR(30) NOT NULL,
 manifest_schema_version VARCHAR(20) NOT NULL, generator_version VARCHAR(40) NOT NULL,
 form_id BIGINT UNSIGNED NOT NULL, form_name VARCHAR(150) NOT NULL, table_name VARCHAR(64) NOT NULL,
 filename VARCHAR(255) NOT NULL, file_size_bytes BIGINT UNSIGNED NOT NULL, file_sha256 CHAR(64) NOT NULL,
 payload_sha256 CHAR(64) NOT NULL, manifest_sha256 CHAR(64) NOT NULL,
 content_forms INT UNSIGNED NOT NULL DEFAULT 0, content_fields INT UNSIGNED NOT NULL DEFAULT 0,
 content_relations INT UNSIGNED NOT NULL DEFAULT 0, content_tables INT UNSIGNED NOT NULL DEFAULT 0,
 content_cycles INT UNSIGNED NOT NULL DEFAULT 0, content_seed_rows INT UNSIGNED NOT NULL DEFAULT 0,
 export_options_json LONGTEXT NULL, exported_by VARCHAR(190) NULL, exported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id), KEY idx_package_exports_package_id (package_id), KEY idx_package_exports_form_id (form_id),
 KEY idx_package_exports_file_sha256 (file_sha256), KEY idx_package_exports_exported_at (exported_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE dataform_package_installations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 package_id CHAR(32) NOT NULL, package_type VARCHAR(20) NOT NULL, package_version VARCHAR(30) NOT NULL,
 manifest_schema_version VARCHAR(20) NOT NULL, form_name VARCHAR(150) NOT NULL, table_name VARCHAR(64) NOT NULL,
 status VARCHAR(20) NOT NULL, preview_json LONGTEXT NULL, result_json LONGTEXT NULL, error_message TEXT NULL,
 backup_json LONGTEXT NULL, rollback_token CHAR(64) NULL, rolled_back_at DATETIME NULL, rollback_result_json LONGTEXT NULL,
 installed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id), KEY idx_package_installations_package_id (package_id), KEY idx_package_installations_status (status), KEY idx_package_installations_installed_at (installed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id INT UNSIGNED NULL, username VARCHAR(100) NULL, role VARCHAR(30) NULL,
 action VARCHAR(100) NOT NULL, route VARCHAR(255) NOT NULL, http_method VARCHAR(10) NOT NULL,
 status VARCHAR(30) NOT NULL, ip_address VARCHAR(45) NULL, user_agent VARCHAR(500) NULL,
 details_json LONGTEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id), KEY idx_audit_created_at (created_at), KEY idx_audit_user_id (user_id), KEY idx_audit_route (route), KEY idx_audit_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE dataform_schema_baselines (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 baseline_key VARCHAR(100) NOT NULL,
 product_version VARCHAR(50) NOT NULL,
 schema_sha256 CHAR(64) NOT NULL,
 source_path VARCHAR(255) NOT NULL,
 installed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (id), UNIQUE KEY uq_schema_baseline_key (baseline_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_action_status (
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

CREATE TABLE password_action_history (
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

SET FOREIGN_KEY_CHECKS=1;
