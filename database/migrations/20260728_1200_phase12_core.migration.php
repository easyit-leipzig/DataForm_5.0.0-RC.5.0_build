<?php
declare(strict_types=1);

use EasyDidak\Modules\Migration\MigrationManager;

return [
    'key' => '20260728_1200_phase12_core',
    'name' => 'Phase 12 – DataForm-Kernschema',
    'description' => 'Erzeugt und ergänzt DataForms, Felder, Relationen und die Phase-12-Eigenschaften.',
    'up' => static function (PDO $pdo, MigrationManager $migration): void {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `dataform_forms` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(150) NOT NULL,
                `table_name` VARCHAR(64) NOT NULL,
                `description` TEXT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_dataform_forms_name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `dataform_fields` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `form_id` BIGINT UNSIGNED NOT NULL,
                `column_name` VARCHAR(64) NOT NULL,
                `label` VARCHAR(150) NOT NULL,
                `widget_type` VARCHAR(40) NOT NULL DEFAULT 'text',
                `placeholder` VARCHAR(255) NULL,
                `help_text` VARCHAR(500) NULL,
                `is_required` TINYINT(1) NOT NULL DEFAULT 0,
                `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
                `is_readonly` TINYINT(1) NOT NULL DEFAULT 0,
                `sort_order` INT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_dataform_field` (`form_id`,`column_name`),
                KEY `idx_dataform_fields_form` (`form_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `dataform_relations` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(150) NOT NULL,
                `source_table` VARCHAR(64) NOT NULL,
                `source_field` VARCHAR(64) NOT NULL,
                `relation_type` VARCHAR(30) NOT NULL,
                `target_table` VARCHAR(64) NOT NULL,
                `target_value_column` VARCHAR(64) NOT NULL,
                `target_label_column` VARCHAR(64) NOT NULL,
                `junction_table` VARCHAR(64) NULL,
                `junction_source_column` VARCHAR(64) NULL,
                `junction_target_column` VARCHAR(64) NULL,
                `widget_type` VARCHAR(40) NOT NULL DEFAULT 'select',
                `empty_option_label` VARCHAR(150) NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $formColumns = [
            'form_title' => "VARCHAR(200) NULL AFTER `description`",
            'submit_label' => "VARCHAR(100) NOT NULL DEFAULT 'Speichern' AFTER `form_title`",
            'success_message' => "VARCHAR(500) NULL AFTER `submit_label`",
            'records_per_page' => "INT UNSIGNED NOT NULL DEFAULT 20 AFTER `success_message`",
            'css_class' => "VARCHAR(120) NULL AFTER `records_per_page`",
            'show_description' => "TINYINT(1) NOT NULL DEFAULT 1 AFTER `css_class`",
            'allow_create' => "TINYINT(1) NOT NULL DEFAULT 1 AFTER `show_description`",
            'allow_update' => "TINYINT(1) NOT NULL DEFAULT 1 AFTER `allow_create`",
            'allow_delete' => "TINYINT(1) NOT NULL DEFAULT 1 AFTER `allow_update`",
        ];

        foreach ($formColumns as $column => $definition) {
            $migration->addColumnIfMissing('dataform_forms', $column, $definition);
        }

        $fieldColumns = [
            'relation_table' => "VARCHAR(64) NULL AFTER `sort_order`",
            'relation_value_column' => "VARCHAR(64) NULL AFTER `relation_table`",
            'relation_label_column' => "VARCHAR(64) NULL AFTER `relation_value_column`",
            'empty_option_label' => "VARCHAR(150) NULL AFTER `relation_label_column`",
            'junction_table' => "VARCHAR(64) NULL AFTER `empty_option_label`",
            'junction_local_column' => "VARCHAR(64) NULL AFTER `junction_table`",
            'junction_target_column' => "VARCHAR(64) NULL AFTER `junction_local_column`",
            'dependency_parent_field' => "VARCHAR(64) NULL AFTER `junction_target_column`",
            'dependency_filter_column' => "VARCHAR(64) NULL AFTER `dependency_parent_field`",
        ];

        foreach ($fieldColumns as $column => $definition) {
            $migration->addColumnIfMissing('dataform_fields', $column, $definition);
        }

        $pdo->exec(
            "UPDATE dataform_forms
             SET submit_label = 'Speichern'
             WHERE submit_label IS NULL OR TRIM(submit_label) = ''"
        );
        $pdo->exec(
            "UPDATE dataform_forms
             SET records_per_page = 20
             WHERE records_per_page IS NULL
                OR records_per_page < 5
                OR records_per_page > 200"
        );
    },
];
