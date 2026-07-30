<?php
declare(strict_types=1);
return new class {
 public function up(PDO $pdo): void {
  $pdo->exec("CREATE TABLE IF NOT EXISTS security_settings (setting_key VARCHAR(100) PRIMARY KEY,setting_value VARCHAR(255) NOT NULL,updated_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $defaults=['session_idle_timeout'=>'1800','session_absolute_timeout'=>'28800','session_regenerate_interval'=>'900','session_cleanup_probability'=>'5','session_retention_days'=>'30','max_login_attempts'=>'5','login_lockout_seconds'=>'900','password_min_length'=>'12','trusted_device_days'=>'30','admin_2fa_required'=>'0'];
  $stmt=$pdo->prepare('INSERT IGNORE INTO security_settings(setting_key,setting_value,updated_at) VALUES(:k,:v,NOW())');
  foreach($defaults as $k=>$v)$stmt->execute(['k'=>$k,'v'=>$v]);
 }
 public function down(PDO $pdo): void { $pdo->exec('DROP TABLE IF EXISTS security_settings'); }
};
