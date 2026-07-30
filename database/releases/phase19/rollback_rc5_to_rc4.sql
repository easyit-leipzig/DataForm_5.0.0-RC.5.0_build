-- Kontrolliertes Schema-Rollback RC.5 Phase 19 -> RC.4-Vergleichsbasis
SET NAMES utf8mb4;
DROP TABLE IF EXISTS dataform_schema_baselines;
DROP TABLE IF EXISTS audit_logs;
ALTER TABLE users DROP COLUMN IF EXISTS updated_at;
ALTER TABLE users DROP COLUMN IF EXISTS last_login_at;
ALTER TABLE users MODIFY role VARCHAR(30) NOT NULL DEFAULT 'admin';
DELETE FROM app_settings WHERE setting_key IN ('schema_baseline','database_release');
