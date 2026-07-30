<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use PDO;
use RuntimeException;

final class FormManager
{
    public function __construct(private PDO $pdo)
    {
        $this->ensureSchema();
    }

    public function ensureSchema(): void
    {
        $this->pdo->exec(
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

        $this->pdo->exec(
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

        $this->ensureColumn('dataform_fields', 'relation_table', "VARCHAR(64) NULL AFTER `sort_order`");
        $this->ensureColumn('dataform_fields', 'relation_value_column', "VARCHAR(64) NULL AFTER `relation_table`");
        $this->ensureColumn('dataform_fields', 'relation_label_column', "VARCHAR(64) NULL AFTER `relation_value_column`");
        $this->ensureColumn('dataform_fields', 'empty_option_label', "VARCHAR(150) NULL AFTER `relation_label_column`");
        $this->ensureColumn('dataform_fields', 'junction_table', "VARCHAR(64) NULL AFTER `empty_option_label`");
        $this->ensureColumn('dataform_fields', 'junction_local_column', "VARCHAR(64) NULL AFTER `junction_table`");
        $this->ensureColumn('dataform_fields', 'junction_target_column', "VARCHAR(64) NULL AFTER `junction_local_column`");
        $this->ensureColumn('dataform_fields', 'dependency_parent_field', "VARCHAR(64) NULL AFTER `junction_target_column`");
        $this->ensureColumn('dataform_fields', 'dependency_filter_column', "VARCHAR(64) NULL AFTER `dependency_parent_field`");
        $this->ensureColumn('dataform_forms', 'form_title', "VARCHAR(200) NULL AFTER `description`");
        $this->ensureColumn('dataform_forms', 'submit_label', "VARCHAR(100) NOT NULL DEFAULT 'Speichern' AFTER `form_title`");
        $this->ensureColumn('dataform_forms', 'success_message', "VARCHAR(500) NULL AFTER `submit_label`");
        $this->ensureColumn('dataform_forms', 'records_per_page', "INT UNSIGNED NOT NULL DEFAULT 20 AFTER `success_message`");
        $this->ensureColumn('dataform_forms', 'css_class', "VARCHAR(120) NULL AFTER `records_per_page`");
        $this->ensureColumn('dataform_forms', 'show_description', "TINYINT(1) NOT NULL DEFAULT 1 AFTER `css_class`");
        $this->ensureColumn('dataform_forms', 'allow_create', "TINYINT(1) NOT NULL DEFAULT 1 AFTER `show_description`");
        $this->ensureColumn('dataform_forms', 'allow_update', "TINYINT(1) NOT NULL DEFAULT 1 AFTER `allow_create`");
        $this->ensureColumn('dataform_forms', 'allow_delete', "TINYINT(1) NOT NULL DEFAULT 1 AFTER `allow_update`");
    }

    private function ensureColumn(string $table, string $column, string $definition): void
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column"
        );
        $stmt->execute(['table' => $table, 'column' => $column]);
        if ((int)$stmt->fetchColumn() === 0) {
            $this->pdo->exec(
                "ALTER TABLE `" . $table . "` ADD COLUMN `" . $column . "` " . $definition
            );
        }
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        return $this->pdo->query(
            "SELECT f.*, COUNT(ff.id) AS field_count
             FROM dataform_forms f
             LEFT JOIN dataform_fields ff ON ff.form_id = f.id
             GROUP BY f.id
             ORDER BY f.name"
        )->fetchAll();
    }

    /** @return array<string,mixed> */
    public function find(int $id): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM dataform_forms WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $form = $stmt->fetch();
        if (!is_array($form)) {
            throw new RuntimeException('Die DataForm wurde nicht gefunden.');
        }
        return $form;
    }

    /** @return list<array<string,mixed>> */
    public function fields(int $formId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM dataform_fields WHERE form_id = :form_id ORDER BY sort_order, id"
        );
        $stmt->execute(['form_id' => $formId]);
        return $stmt->fetchAll();
    }

    public function create(string $name, string $table, string $description, array $columns): int
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 150) {
            throw new RuntimeException('Der Formularname ist erforderlich und darf höchstens 150 Zeichen enthalten.');
        }

        (new SchemaReader($this->pdo))->assertTableExists($table);
        if (str_starts_with($table, 'dataform_')) {
            throw new RuntimeException('DataForm-Systemtabellen können nicht als Zielformular verwendet werden.');
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO dataform_forms (name, table_name, description)
             VALUES (:name, :table_name, :description)"
        );
        $stmt->execute([
            'name' => $name,
            'table_name' => $table,
            'description' => $description !== '' ? $description : null,
        ]);
        $formId = (int) $this->pdo->lastInsertId();

        $insert = $this->pdo->prepare(
            "INSERT INTO dataform_fields
             (form_id, column_name, label, widget_type, is_required, is_visible, is_readonly, sort_order)
             VALUES
             (:form_id, :column_name, :label, :widget_type, :is_required, :is_visible, :is_readonly, :sort_order)"
        );

        $sort = 0;
        foreach ($columns as $column) {
            $columnName = (string) $column['COLUMN_NAME'];
            $extra = strtolower((string) ($column['EXTRA'] ?? ''));
            $isPrimary = (string) ($column['COLUMN_KEY'] ?? '') === 'PRI';
            $visible = !($isPrimary || str_contains($extra, 'auto_increment'));
            $insert->execute([
                'form_id' => $formId,
                'column_name' => $columnName,
                'label' => $this->humanize($columnName),
                'widget_type' => $this->guessWidget((string) ($column['COLUMN_TYPE'] ?? 'varchar')),
                'is_required' => ((string) ($column['IS_NULLABLE'] ?? 'YES') === 'NO' && $visible) ? 1 : 0,
                'is_visible' => $visible ? 1 : 0,
                'is_readonly' => $visible ? 0 : 1,
                'sort_order' => $sort++,
            ]);
        }

        return $formId;
    }


    public function updateProperties(int $formId, array $input): void
    {
        $current = $this->find($formId);

        $name = trim((string)($input['name'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $formTitle = trim((string)($input['form_title'] ?? ''));
        $submitLabel = trim((string)($input['submit_label'] ?? 'Speichern'));
        $successMessage = trim((string)($input['success_message'] ?? ''));
        $cssClass = trim((string)($input['css_class'] ?? ''));
        $recordsPerPage = filter_var($input['records_per_page'] ?? 20, FILTER_VALIDATE_INT);

        if ($name === '' || mb_strlen($name) > 150) {
            throw new RuntimeException('Der DataForm-Name ist erforderlich und darf höchstens 150 Zeichen enthalten.');
        }
        if ($formTitle !== '' && mb_strlen($formTitle) > 200) {
            throw new RuntimeException('Der sichtbare Formulartitel darf höchstens 200 Zeichen enthalten.');
        }
        if ($submitLabel === '' || mb_strlen($submitLabel) > 100) {
            throw new RuntimeException('Die Beschriftung der Speichern-Schaltfläche ist ungültig.');
        }
        if ($successMessage !== '' && mb_strlen($successMessage) > 500) {
            throw new RuntimeException('Die Erfolgsmeldung darf höchstens 500 Zeichen enthalten.');
        }
        if (!$recordsPerPage || $recordsPerPage < 5 || $recordsPerPage > 200) {
            throw new RuntimeException('Datensätze pro Seite müssen zwischen 5 und 200 liegen.');
        }
        if ($cssClass !== '' && !preg_match('/^[A-Za-z_][A-Za-z0-9_\-\s]{0,119}$/', $cssClass)) {
            throw new RuntimeException('Die CSS-Klasse enthält ungültige Zeichen.');
        }

        $stmt = $this->pdo->prepare(
            "UPDATE dataform_forms SET
                name = :name,
                description = :description,
                form_title = :form_title,
                submit_label = :submit_label,
                success_message = :success_message,
                records_per_page = :records_per_page,
                css_class = :css_class,
                show_description = :show_description,
                allow_create = :allow_create,
                allow_update = :allow_update,
                allow_delete = :allow_delete,
                is_active = :is_active
             WHERE id = :id"
        );
        $stmt->execute([
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'form_title' => $formTitle !== '' ? $formTitle : null,
            'submit_label' => $submitLabel,
            'success_message' => $successMessage !== '' ? $successMessage : null,
            'records_per_page' => (int)$recordsPerPage,
            'css_class' => $cssClass !== '' ? $cssClass : null,
            'show_description' => isset($input['show_description']) ? 1 : 0,
            'allow_create' => isset($input['allow_create']) ? 1 : 0,
            'allow_update' => isset($input['allow_update']) ? 1 : 0,
            'allow_delete' => isset($input['allow_delete']) ? 1 : 0,
            'is_active' => isset($input['is_active']) ? 1 : 0,
            'id' => $formId,
        ]);
    }

    public function duplicate(int $formId, string $newName): int
    {
        $source = $this->find($formId);
        $fields = $this->fields($formId);
        $newName = trim($newName);

        if ($newName === '' || mb_strlen($newName) > 150) {
            throw new RuntimeException('Für die Kopie wird ein gültiger DataForm-Name benötigt.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO dataform_forms
                (name, table_name, description, form_title, submit_label, success_message,
                 records_per_page, css_class, show_description, allow_create,
                 allow_update, allow_delete, is_active)
                VALUES
                (:name, :table_name, :description, :form_title, :submit_label, :success_message,
                 :records_per_page, :css_class, :show_description, :allow_create,
                 :allow_update, :allow_delete, 0)"
            );
            $stmt->execute([
                'name' => $newName,
                'table_name' => $source['table_name'],
                'description' => $source['description'],
                'form_title' => $source['form_title'] ?? null,
                'submit_label' => $source['submit_label'] ?? 'Speichern',
                'success_message' => $source['success_message'] ?? null,
                'records_per_page' => $source['records_per_page'] ?? 20,
                'css_class' => $source['css_class'] ?? null,
                'show_description' => $source['show_description'] ?? 1,
                'allow_create' => $source['allow_create'] ?? 1,
                'allow_update' => $source['allow_update'] ?? 1,
                'allow_delete' => $source['allow_delete'] ?? 1,
            ]);
            $newId = (int)$this->pdo->lastInsertId();

            $insert = $this->pdo->prepare(
                "INSERT INTO dataform_fields
                (form_id, column_name, label, widget_type, placeholder, help_text,
                 is_required, is_visible, is_readonly, sort_order, relation_table,
                 relation_value_column, relation_label_column, empty_option_label,
                 junction_table, junction_local_column, junction_target_column,
                 dependency_parent_field, dependency_filter_column)
                VALUES
                (:form_id, :column_name, :label, :widget_type, :placeholder, :help_text,
                 :is_required, :is_visible, :is_readonly, :sort_order, :relation_table,
                 :relation_value_column, :relation_label_column, :empty_option_label,
                 :junction_table, :junction_local_column, :junction_target_column,
                 :dependency_parent_field, :dependency_filter_column)"
            );

            foreach ($fields as $field) {
                $field['form_id'] = $newId;
                unset($field['id']);
                $insert->execute([
                    'form_id' => $newId,
                    'column_name' => $field['column_name'],
                    'label' => $field['label'],
                    'widget_type' => $field['widget_type'],
                    'placeholder' => $field['placeholder'],
                    'help_text' => $field['help_text'],
                    'is_required' => $field['is_required'],
                    'is_visible' => $field['is_visible'],
                    'is_readonly' => $field['is_readonly'],
                    'sort_order' => $field['sort_order'],
                    'relation_table' => $field['relation_table'],
                    'relation_value_column' => $field['relation_value_column'],
                    'relation_label_column' => $field['relation_label_column'],
                    'empty_option_label' => $field['empty_option_label'],
                    'junction_table' => $field['junction_table'],
                    'junction_local_column' => $field['junction_local_column'],
                    'junction_target_column' => $field['junction_target_column'],
                    'dependency_parent_field' => $field['dependency_parent_field'],
                    'dependency_filter_column' => $field['dependency_filter_column'],
                ]);
            }

            $this->pdo->commit();
            return $newId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $formId): void
    {
        $this->find($formId);
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("DELETE FROM dataform_fields WHERE form_id = :form_id");
            $stmt->execute(['form_id' => $formId]);

            $stmt = $this->pdo->prepare("DELETE FROM dataform_forms WHERE id = :id");
            $stmt->execute(['id' => $formId]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updateFields(int $formId, array $payload): void
    {
        $this->find($formId);
        $existing = $this->fields($formId);
        $allowedWidgets = ['text','textarea','number','decimal','date','datetime-local','checkbox','email','url','hidden','select','multiselect','many_to_many'];

        $stmt = $this->pdo->prepare(
            "UPDATE dataform_fields SET
                label = :label,
                widget_type = :widget_type,
                placeholder = :placeholder,
                help_text = :help_text,
                is_required = :is_required,
                is_visible = :is_visible,
                is_readonly = :is_readonly,
                sort_order = :sort_order,
                relation_table = :relation_table,
                relation_value_column = :relation_value_column,
                relation_label_column = :relation_label_column,
                empty_option_label = :empty_option_label,
                junction_table = :junction_table,
                junction_local_column = :junction_local_column,
                junction_target_column = :junction_target_column,
                dependency_parent_field = :dependency_parent_field,
                dependency_filter_column = :dependency_filter_column
             WHERE id = :id AND form_id = :form_id"
        );

        foreach ($existing as $index => $field) {
            $id = (int) $field['id'];
            $row = $payload[$id] ?? [];
            $label = trim((string) ($row['label'] ?? $field['label']));
            $widget = (string) ($row['widget_type'] ?? $field['widget_type']);
            if ($label === '') {
                throw new RuntimeException('Jedes sichtbare Feld benötigt eine Bezeichnung.');
            }
            if (!in_array($widget, $allowedWidgets, true)) {
                throw new RuntimeException('Ein nicht erlaubter Widget-Typ wurde übermittelt.');
            }

            $stmt->execute([
                'label' => $label,
                'widget_type' => $widget,
                'placeholder' => $this->nullableText($row['placeholder'] ?? null, 255),
                'help_text' => $this->nullableText($row['help_text'] ?? null, 500),
                'is_required' => isset($row['is_required']) ? 1 : 0,
                'is_visible' => isset($row['is_visible']) ? 1 : 0,
                'is_readonly' => isset($row['is_readonly']) ? 1 : 0,
                'sort_order' => (int) ($row['sort_order'] ?? $index),
                'relation_table' => $this->nullableIdentifier($row['relation_table'] ?? null),
                'relation_value_column' => $this->nullableIdentifier($row['relation_value_column'] ?? null),
                'relation_label_column' => $this->nullableIdentifier($row['relation_label_column'] ?? null),
                'empty_option_label' => $this->nullableText($row['empty_option_label'] ?? null, 150),
                'junction_table' => $this->nullableIdentifier($row['junction_table'] ?? null),
                'junction_local_column' => $this->nullableIdentifier($row['junction_local_column'] ?? null),
                'junction_target_column' => $this->nullableIdentifier($row['junction_target_column'] ?? null),
                'dependency_parent_field' => $this->nullableIdentifier($row['dependency_parent_field'] ?? null),
                'dependency_filter_column' => $this->nullableIdentifier($row['dependency_filter_column'] ?? null),
                'id' => $id,
                'form_id' => $formId,
            ]);
        }
    }

    private function nullableIdentifier(mixed $value): ?string
    {
        $value = trim((string)$value);
        if ($value === '') return null;
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $value)) {
            throw new RuntimeException('Eine Relation enthält einen ungültigen Tabellen- oder Spaltennamen.');
        }
        return $value;
    }

    private function nullableText(mixed $value, int $max): ?string
    {
        $value = trim((string) $value);
        if ($value === '') return null;
        return mb_substr($value, 0, $max);
    }

    private function humanize(string $value): string
    {
        return mb_convert_case(str_replace('_', ' ', $value), MB_CASE_TITLE, 'UTF-8');
    }

    private function guessWidget(string $columnType): string
    {
        $type = strtolower($columnType);
        return match (true) {
            str_contains($type, 'text') => 'textarea',
            str_contains($type, 'tinyint(1)') => 'checkbox',
            str_contains($type, 'datetime'), str_contains($type, 'timestamp') => 'datetime-local',
            preg_match('/^date/', $type) === 1 => 'date',
            str_contains($type, 'decimal'), str_contains($type, 'float'), str_contains($type, 'double') => 'decimal',
            str_contains($type, 'int') => 'number',
            default => 'text',
        };
    }
}
