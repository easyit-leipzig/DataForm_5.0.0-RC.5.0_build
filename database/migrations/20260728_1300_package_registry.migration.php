<?php
declare(strict_types=1);

use EasyDidak\Modules\Migration\MigrationManager;

return [
    'key' => '20260728_1300_package_registry',
    'name' => 'Paketregister und Exportnachweis',
    'description' => 'Erzeugt die zentrale Historie für Paketexporte und SHA-256-Nachweise.',
    'up' => static function (PDO $pdo, MigrationManager $migration): void {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `dataform_package_exports` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `package_id` CHAR(32) NOT NULL,
                `package_type` VARCHAR(20) NOT NULL,
                `package_version` VARCHAR(30) NOT NULL,
                `manifest_schema_version` VARCHAR(20) NOT NULL,
                `generator_version` VARCHAR(40) NOT NULL,
                `form_id` BIGINT UNSIGNED NOT NULL,
                `form_name` VARCHAR(150) NOT NULL,
                `table_name` VARCHAR(64) NOT NULL,
                `filename` VARCHAR(255) NOT NULL,
                `file_size_bytes` BIGINT UNSIGNED NOT NULL,
                `file_sha256` CHAR(64) NOT NULL,
                `payload_sha256` CHAR(64) NOT NULL,
                `manifest_sha256` CHAR(64) NOT NULL,
                `content_forms` INT UNSIGNED NOT NULL DEFAULT 0,
                `content_fields` INT UNSIGNED NOT NULL DEFAULT 0,
                `content_relations` INT UNSIGNED NOT NULL DEFAULT 0,
                `content_tables` INT UNSIGNED NOT NULL DEFAULT 0,
                `content_cycles` INT UNSIGNED NOT NULL DEFAULT 0,
                `content_seed_rows` INT UNSIGNED NOT NULL DEFAULT 0,
                `export_options_json` LONGTEXT NULL,
                `exported_by` VARCHAR(190) NULL,
                `exported_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_package_exports_package_id` (`package_id`),
                KEY `idx_package_exports_form_id` (`form_id`),
                KEY `idx_package_exports_file_sha256` (`file_sha256`),
                KEY `idx_package_exports_exported_at` (`exported_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    },
];
