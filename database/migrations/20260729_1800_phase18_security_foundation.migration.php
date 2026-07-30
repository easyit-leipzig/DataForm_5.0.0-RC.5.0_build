<?php
declare(strict_types=1);

use EasyDidak\Modules\Migration\MigrationManager;

return [
    'key' => '20260729_1800_phase18_security_foundation',
    'name' => 'Phase 18 Sicherheitsfundament',
    'description' => 'Erweitert Benutzerrollen und legt das Audit-Log an.',
    'up' => static function (PDO $pdo, MigrationManager $migration): void {
        $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
        $pdo->exec("ALTER TABLE users MODIFY role ENUM('admin','editor','viewer') NOT NULL DEFAULT 'viewer'");
        if (!in_array('last_login_at', $columns, true)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN last_login_at DATETIME NULL AFTER active");
        }
        if (!in_array('updated_at', $columns, true)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NULL,
            username VARCHAR(100) NULL,
            role VARCHAR(30) NULL,
            action VARCHAR(100) NOT NULL,
            route VARCHAR(255) NOT NULL,
            http_method VARCHAR(10) NOT NULL,
            status VARCHAR(30) NOT NULL,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(500) NULL,
            details_json LONGTEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_audit_created_at (created_at),
            KEY idx_audit_user_id (user_id),
            KEY idx_audit_route (route),
            KEY idx_audit_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    },
];
