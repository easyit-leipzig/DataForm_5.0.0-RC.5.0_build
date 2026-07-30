<?php
declare(strict_types=1);
return [
 'up'=>static function(PDO $pdo):void{
  $cols=$pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
  if(!in_array('password_expires_at',$cols,true)) $pdo->exec("ALTER TABLE users ADD COLUMN password_expires_at DATETIME NULL AFTER password_changed_at");
  if(!in_array('force_password_change',$cols,true)) $pdo->exec("ALTER TABLE users ADD COLUMN force_password_change TINYINT(1) NOT NULL DEFAULT 0 AFTER password_expires_at");
  $pdo->exec("CREATE TABLE IF NOT EXISTS password_history (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,password_hash VARCHAR(255) NOT NULL,changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,CONSTRAINT fk_password_history_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,INDEX idx_password_history_user_changed(user_id,changed_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $pdo->exec("UPDATE users SET password_changed_at=COALESCE(password_changed_at,NOW()), password_expires_at=COALESCE(password_expires_at,DATE_ADD(NOW(),INTERVAL CASE security_level WHEN 'critical' THEN 60 WHEN 'enhanced' THEN 90 WHEN 'basic' THEN 365 ELSE 180 END DAY))");
 },
 'down'=>static function(PDO $pdo):void{$pdo->exec('DROP TABLE IF EXISTS password_history');}
];
