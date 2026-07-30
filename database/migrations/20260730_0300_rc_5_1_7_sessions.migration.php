<?php
declare(strict_types=1);
return new class {
 public function up(PDO $pdo): void { $pdo->exec("CREATE TABLE IF NOT EXISTS user_sessions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,token_hash CHAR(64) NOT NULL,ip_address VARCHAR(45) NULL,user_agent VARCHAR(500) NULL,created_at DATETIME NOT NULL,last_activity_at DATETIME NOT NULL,expires_at DATETIME NOT NULL,revoked_at DATETIME NULL,UNIQUE KEY uq_user_sessions_token(token_hash),KEY idx_user_sessions_active(user_id,revoked_at,expires_at),CONSTRAINT fk_user_sessions_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"); }
 public function down(PDO $pdo): void { $pdo->exec('DROP TABLE IF EXISTS user_sessions'); }
};
