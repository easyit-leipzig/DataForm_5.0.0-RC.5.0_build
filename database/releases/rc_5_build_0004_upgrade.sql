-- DataForm 5.0.0-RC.5.build.0004
-- Kontobezogene Sicherheitsstufen und zentrale 2FA-Pflicht

SET @column_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'security_level'
);
SET @sql := IF(@column_exists = 0,
  "ALTER TABLE users ADD COLUMN security_level VARCHAR(20) NOT NULL DEFAULT 'standard' AFTER role",
  "SELECT 1"
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE users
SET security_level='standard'
WHERE security_level IS NULL OR security_level NOT IN ('basic','standard','enhanced','critical');

UPDATE users
SET security_level='enhanced', force_2fa=1
WHERE role='admin' AND security_level='basic';

UPDATE users
SET force_2fa=1
WHERE security_level IN ('enhanced','critical');
