<?php
declare(strict_types=1);

use EasyDidak\Modules\Migration\MigrationManager;

return [
    'key' => '20260729_1900_phase19_database_baseline',
    'name' => 'Phase 19 Datenbankbaseline',
    'description' => 'Registriert den konsolidierten Clean-Schema-Stand und die Releasekennung.',
    'up' => static function (PDO $pdo, MigrationManager $migration): void {
        $pdo->exec("CREATE TABLE IF NOT EXISTS dataform_schema_baselines (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            baseline_key VARCHAR(100) NOT NULL,
            product_version VARCHAR(50) NOT NULL,
            schema_sha256 CHAR(64) NOT NULL,
            source_path VARCHAR(255) NOT NULL,
            installed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_schema_baseline_key (baseline_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $settings = $pdo->prepare("INSERT INTO app_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_at=CURRENT_TIMESTAMP");
        $settings->execute(['schema_baseline', 'phase19-clean']);
        $settings->execute(['database_release', '4.0.0-RC.5.0-pre3']);
    },
];
