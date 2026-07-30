-- ============================================================================
-- easyDidak – Konsolidierte Migration Phase 12
-- Version: RC.4.16.0
-- Ziel: MariaDB 10.4+ / MySQL 8+
-- Ausführung: gegen eine bestehende easyDidak-Datenbank
--
-- Eigenschaften:
--   * mehrfach ausführbar
--   * keine Nutzdatenlöschung
--   * keine Umbenennung bestehender Tabellen
--   * ergänzt fehlende Phase-12-Metadaten
-- ============================================================================

SET NAMES utf8mb4;
SET @OLD_SQL_MODE = @@SQL_MODE;
SET SQL_MODE = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- ----------------------------------------------------------------------------
-- 1. Basistabelle: DataForms
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `dataform_forms`
(
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `table_name` VARCHAR(64) NOT NULL,
    `description` TEXT NULL,
    `form_title` VARCHAR(200) NULL,
    `submit_label` VARCHAR(100) NOT NULL DEFAULT 'Speichern',
    `success_message` VARCHAR(500) NULL,
    `records_per_page` INT UNSIGNED NOT NULL DEFAULT 20,
    `css_class` VARCHAR(120) NULL,
    `show_description` TINYINT(1) NOT NULL DEFAULT 1,
    `allow_create` TINYINT(1) NOT NULL DEFAULT 1,
    `allow_update` TINYINT(1) NOT NULL DEFAULT 1,
    `allow_delete` TINYINT(1) NOT NULL DEFAULT 1,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_dataform_forms_name` (`name`),
    KEY `idx_dataform_forms_table` (`table_name`),
    KEY `idx_dataform_forms_active` (`is_active`)
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `dataform_forms`
    ADD COLUMN IF NOT EXISTS `form_title`
        VARCHAR(200) NULL AFTER `description`,
    ADD COLUMN IF NOT EXISTS `submit_label`
        VARCHAR(100) NOT NULL DEFAULT 'Speichern' AFTER `form_title`,
    ADD COLUMN IF NOT EXISTS `success_message`
        VARCHAR(500) NULL AFTER `submit_label`,
    ADD COLUMN IF NOT EXISTS `records_per_page`
        INT UNSIGNED NOT NULL DEFAULT 20 AFTER `success_message`,
    ADD COLUMN IF NOT EXISTS `css_class`
        VARCHAR(120) NULL AFTER `records_per_page`,
    ADD COLUMN IF NOT EXISTS `show_description`
        TINYINT(1) NOT NULL DEFAULT 1 AFTER `css_class`,
    ADD COLUMN IF NOT EXISTS `allow_create`
        TINYINT(1) NOT NULL DEFAULT 1 AFTER `show_description`,
    ADD COLUMN IF NOT EXISTS `allow_update`
        TINYINT(1) NOT NULL DEFAULT 1 AFTER `allow_create`,
    ADD COLUMN IF NOT EXISTS `allow_delete`
        TINYINT(1) NOT NULL DEFAULT 1 AFTER `allow_update`;

-- ----------------------------------------------------------------------------
-- 2. Basistabelle: DataForm-Felder
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `dataform_fields`
(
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
    `relation_table` VARCHAR(64) NULL,
    `relation_value_column` VARCHAR(64) NULL,
    `relation_label_column` VARCHAR(64) NULL,
    `empty_option_label` VARCHAR(150) NULL,
    `junction_table` VARCHAR(64) NULL,
    `junction_local_column` VARCHAR(64) NULL,
    `junction_target_column` VARCHAR(64) NULL,
    `dependency_parent_field` VARCHAR(64) NULL,
    `dependency_filter_column` VARCHAR(64) NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_dataform_field` (`form_id`, `column_name`),
    KEY `idx_dataform_fields_form` (`form_id`),
    KEY `idx_dataform_fields_relation_table` (`relation_table`),
    KEY `idx_dataform_fields_junction_table` (`junction_table`)
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `dataform_fields`
    ADD COLUMN IF NOT EXISTS `relation_table`
        VARCHAR(64) NULL AFTER `sort_order`,
    ADD COLUMN IF NOT EXISTS `relation_value_column`
        VARCHAR(64) NULL AFTER `relation_table`,
    ADD COLUMN IF NOT EXISTS `relation_label_column`
        VARCHAR(64) NULL AFTER `relation_value_column`,
    ADD COLUMN IF NOT EXISTS `empty_option_label`
        VARCHAR(150) NULL AFTER `relation_label_column`,
    ADD COLUMN IF NOT EXISTS `junction_table`
        VARCHAR(64) NULL AFTER `empty_option_label`,
    ADD COLUMN IF NOT EXISTS `junction_local_column`
        VARCHAR(64) NULL AFTER `junction_table`,
    ADD COLUMN IF NOT EXISTS `junction_target_column`
        VARCHAR(64) NULL AFTER `junction_local_column`,
    ADD COLUMN IF NOT EXISTS `dependency_parent_field`
        VARCHAR(64) NULL AFTER `junction_target_column`,
    ADD COLUMN IF NOT EXISTS `dependency_filter_column`
        VARCHAR(64) NULL AFTER `dependency_parent_field`;

-- ----------------------------------------------------------------------------
-- 3. Zentrale Relationsverwaltung
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `dataform_relations`
(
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
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_dataform_relations_source`
        (`source_table`, `source_field`),
    KEY `idx_dataform_relations_target`
        (`target_table`, `target_value_column`),
    KEY `idx_dataform_relations_junction`
        (`junction_table`),
    KEY `idx_dataform_relations_active`
        (`is_active`)
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `dataform_relations`
    ADD COLUMN IF NOT EXISTS `junction_table`
        VARCHAR(64) NULL AFTER `target_label_column`,
    ADD COLUMN IF NOT EXISTS `junction_source_column`
        VARCHAR(64) NULL AFTER `junction_table`,
    ADD COLUMN IF NOT EXISTS `junction_target_column`
        VARCHAR(64) NULL AFTER `junction_source_column`,
    ADD COLUMN IF NOT EXISTS `widget_type`
        VARCHAR(40) NOT NULL DEFAULT 'select'
        AFTER `junction_target_column`,
    ADD COLUMN IF NOT EXISTS `empty_option_label`
        VARCHAR(150) NULL AFTER `widget_type`,
    ADD COLUMN IF NOT EXISTS `is_active`
        TINYINT(1) NOT NULL DEFAULT 1 AFTER `empty_option_label`;

-- ----------------------------------------------------------------------------
-- 4. Standardwerte bestehender Datensätze normalisieren
-- ----------------------------------------------------------------------------

UPDATE `dataform_forms`
SET
    `submit_label` = 'Speichern'
WHERE
    `submit_label` IS NULL
    OR TRIM(`submit_label`) = '';

UPDATE `dataform_forms`
SET
    `records_per_page` = 20
WHERE
    `records_per_page` IS NULL
    OR `records_per_page` < 5
    OR `records_per_page` > 200;

UPDATE `dataform_forms`
SET
    `show_description` = 1
WHERE
    `show_description` IS NULL;

UPDATE `dataform_forms`
SET
    `allow_create` = 1
WHERE
    `allow_create` IS NULL;

UPDATE `dataform_forms`
SET
    `allow_update` = 1
WHERE
    `allow_update` IS NULL;

UPDATE `dataform_forms`
SET
    `allow_delete` = 1
WHERE
    `allow_delete` IS NULL;

-- ----------------------------------------------------------------------------
-- 5. Prüf-Views für die manuelle Abnahme
-- ----------------------------------------------------------------------------

CREATE OR REPLACE VIEW `view_dataform_phase12_status` AS
SELECT
    f.`id`,
    f.`name`,
    f.`table_name`,
    f.`form_title`,
    f.`is_active`,
    f.`allow_create`,
    f.`allow_update`,
    f.`allow_delete`,
    COUNT(ff.`id`) AS `field_count`,
    SUM(
        CASE
            WHEN ff.`relation_table` IS NOT NULL
              OR ff.`junction_table` IS NOT NULL
            THEN 1
            ELSE 0
        END
    ) AS `relation_field_count`
FROM
    `dataform_forms` f
LEFT JOIN
    `dataform_fields` ff
    ON ff.`form_id` = f.`id`
GROUP BY
    f.`id`,
    f.`name`,
    f.`table_name`,
    f.`form_title`,
    f.`is_active`,
    f.`allow_create`,
    f.`allow_update`,
    f.`allow_delete`;

-- ----------------------------------------------------------------------------
-- 6. Abschlussprüfung
-- ----------------------------------------------------------------------------

SELECT
    'dataform_forms' AS `object_name`,
    COUNT(*) AS `row_count`
FROM
    `dataform_forms`

UNION ALL

SELECT
    'dataform_fields',
    COUNT(*)
FROM
    `dataform_fields`

UNION ALL

SELECT
    'dataform_relations',
    COUNT(*)
FROM
    `dataform_relations`;

SET SQL_MODE = @OLD_SQL_MODE;
