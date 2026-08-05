-- DataForm 5.0.0-RC.5.build.0123
-- Kontrolliertes Schema-Rollback RC.5 Phase 19 -> RC.4-Vergleichsbasis
-- Anwendungs-/Nutzdaten in nicht verwalteten Tabellen bleiben erhalten.
SET NAMES utf8mb4;

DROP TABLE IF EXISTS dataform_schema_baselines;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS user_sessions;
DROP TABLE IF EXISTS user_trusted_devices;
DROP TABLE IF EXISTS user_backup_codes;
DROP TABLE IF EXISTS password_history;

ALTER TABLE users DROP COLUMN IF EXISTS updated_at;
ALTER TABLE users DROP COLUMN IF EXISTS totp_secret;
ALTER TABLE users DROP COLUMN IF EXISTS totp_enabled;
ALTER TABLE users DROP COLUMN IF EXISTS force_password_change;
ALTER TABLE users DROP COLUMN IF EXISTS password_expires_at;
ALTER TABLE users DROP COLUMN IF EXISTS last_login_at;
ALTER TABLE users DROP COLUMN IF EXISTS password_changed_at;
ALTER TABLE users DROP COLUMN IF EXISTS last_failed_login_at;
ALTER TABLE users DROP COLUMN IF EXISTS locked_until;
ALTER TABLE users DROP COLUMN IF EXISTS failed_login_attempts;
ALTER TABLE users DROP COLUMN IF EXISTS force_2fa;
ALTER TABLE users DROP COLUMN IF EXISTS security_level;
ALTER TABLE users MODIFY role VARCHAR(30) NOT NULL DEFAULT 'admin';

DELETE FROM app_settings WHERE setting_key IN ('schema_baseline','database_release');
