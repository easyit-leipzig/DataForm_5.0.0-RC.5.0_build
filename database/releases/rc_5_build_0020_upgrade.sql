-- DataForm 5.0.0-RC.5.build.0020
-- Warnschwelle, Diagnoseexport und Fehlerquittierung

ALTER TABLE password_action_sync_runs
  ADD COLUMN acknowledged_at DATETIME NULL AFTER lock_name,
  ADD COLUMN acknowledged_by BIGINT UNSIGNED NULL AFTER acknowledged_at,
  ADD COLUMN acknowledgement_note VARCHAR(1000) NULL AFTER acknowledged_by,
  ADD INDEX idx_password_action_sync_runs_acknowledged (acknowledged_at),
  ADD CONSTRAINT fk_password_action_sync_runs_ack_user FOREIGN KEY (acknowledged_by) REFERENCES users(id) ON DELETE SET NULL;

INSERT INTO security_settings(setting_key,setting_value,updated_at)
VALUES('password_action_sync_stale_threshold_minutes','15',NOW())
ON DUPLICATE KEY UPDATE setting_value=setting_value;
