<?php
declare(strict_types=1);
use EasyDidak\Database\Migration;
return new class implements Migration {
 public function up(PDO $pdo): void {
  $cols=$pdo->query("SHOW COLUMNS FROM users LIKE 'force_2fa'")->fetchAll();
  if(!$cols)$pdo->exec("ALTER TABLE users ADD COLUMN force_2fa TINYINT(1) NOT NULL DEFAULT 0 AFTER totp_enabled");
  $pdo->exec("CREATE TABLE IF NOT EXISTS security_policy_history (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, changed_by BIGINT UNSIGNED NULL, setting_key VARCHAR(100) NOT NULL, old_value VARCHAR(255) NULL, new_value VARCHAR(255) NOT NULL, changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_sph_changed_at(changed_at), CONSTRAINT fk_sph_user FOREIGN KEY(changed_by) REFERENCES users(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
 }
 public function down(PDO $pdo): void { $pdo->exec('DROP TABLE IF EXISTS security_policy_history'); }
};
