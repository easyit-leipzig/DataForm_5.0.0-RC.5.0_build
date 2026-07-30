<?php
declare(strict_types=1);

use EasyDidak\Modules\Migration\MigrationManager;

return [
    'key' => '20260728_1400_package_installation_log',
    'name' => 'Paket-Installationsprotokoll',
    'description' => 'Speichert Vorschau, Ergebnis und Fehler jedes Paketimports.',
    'up' => static function (PDO $pdo, MigrationManager $migration): void {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `dataform_package_installations` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `package_id` CHAR(32) NOT NULL,
                `package_type` VARCHAR(20) NOT NULL,
                `package_version` VARCHAR(30) NOT NULL,
                `manifest_schema_version` VARCHAR(20) NOT NULL,
                `form_name` VARCHAR(150) NOT NULL,
                `table_name` VARCHAR(64) NOT NULL,
                `status` VARCHAR(20) NOT NULL,
                `preview_json` LONGTEXT NULL,
                `result_json` LONGTEXT NULL,
                `error_message` TEXT NULL,
                `installed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_package_installations_package_id` (`package_id`),
                KEY `idx_package_installations_status` (`status`),
                KEY `idx_package_installations_installed_at` (`installed_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    },
];
