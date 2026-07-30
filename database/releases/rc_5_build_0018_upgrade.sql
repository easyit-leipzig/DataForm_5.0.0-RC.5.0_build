-- DataForm 5.0.0-RC.5.build.0018
-- Synchronisationssperre, Fehlerprotokollierung und Laufzeitmessung

ALTER TABLE password_action_sync_runs
  MODIFY status ENUM('success','failed','skipped') NOT NULL,
  ADD COLUMN duration_ms INT UNSIGNED NOT NULL DEFAULT 0 AFTER error_message,
  ADD COLUMN lock_name VARCHAR(191) NULL AFTER duration_ms;
