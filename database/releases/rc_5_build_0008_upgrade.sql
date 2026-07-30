-- DataForm 5.0.0-RC.5.build.0008
INSERT INTO security_settings (setting_key,setting_value,updated_at) VALUES ('password_warning_days','14',NOW()) ON DUPLICATE KEY UPDATE setting_key=setting_key;
