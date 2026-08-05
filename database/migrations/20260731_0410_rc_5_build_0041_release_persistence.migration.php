<?php
declare(strict_types=1);
return [
 'key'=>'20260731_0410_rc_5_build_0041_release_persistence',
 'description'=>'Persistiert Buildstatus, Übergänge, Abnahmen, Snapshots und Repository-Freigaben',
 'up'=>static function(PDO $pdo):void{
  $pdo->exec("CREATE TABLE IF NOT EXISTS build_release_states (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,build_version VARCHAR(80) NOT NULL UNIQUE,status ENUM('WORK','DEV','RELEASE') NOT NULL DEFAULT 'WORK',repository_approved TINYINT(1) NOT NULL DEFAULT 0,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $pdo->exec("CREATE TABLE IF NOT EXISTS build_status_transitions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,build_version VARCHAR(80) NOT NULL,from_status ENUM('WORK','DEV','RELEASE') NOT NULL,to_status ENUM('WORK','DEV','RELEASE') NOT NULL,recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,details_json LONGTEXT NULL,INDEX idx_build_transition(build_version,recorded_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $pdo->exec("CREATE TABLE IF NOT EXISTS build_acceptance_approvals (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,build_version VARCHAR(80) NOT NULL,decision ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',reviewer VARCHAR(120) NOT NULL DEFAULT '',note TEXT NOT NULL,recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX idx_build_approval(build_version,recorded_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $pdo->exec("CREATE TABLE IF NOT EXISTS build_acceptance_snapshots (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,build_version VARCHAR(80) NOT NULL,sha256 CHAR(64) NOT NULL,payload_json LONGTEXT NOT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_build_snapshot(build_version,sha256),INDEX idx_snapshot_created(build_version,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  $pdo->exec("INSERT INTO build_release_states(build_version,status,repository_approved) VALUES ('5.0.0-RC.5.build.0041','WORK',0) ON DUPLICATE KEY UPDATE build_version=VALUES(build_version)");
 }
];
