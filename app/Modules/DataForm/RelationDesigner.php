<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use PDO;
use RuntimeException;
use Throwable;

final class RelationDesigner
{
    public function __construct(private PDO $pdo)
    {
        $this->ensureSchema();
    }

    public function ensureSchema(): void
    {
        $this->pdo->exec(
            "CREATE TABLE IF NOT EXISTS `dataform_relations` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(150) NOT NULL,
                `source_table` VARCHAR(64) NOT NULL,
                `source_field` VARCHAR(64) NOT NULL,
                `relation_type` ENUM('one_to_one','one_to_many','many_to_many') NOT NULL,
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
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_dataform_relation_name` (`name`),
                KEY `idx_relation_source` (`source_table`,`source_field`),
                KEY `idx_relation_target` (`target_table`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        return $this->pdo->query(
            "SELECT * FROM dataform_relations ORDER BY source_table, source_field, name"
        )->fetchAll();
    }

    /** @return array<string,mixed> */
    public function find(int $id): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM dataform_relations WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            throw new RuntimeException('Die Beziehung wurde nicht gefunden.');
        }
        return $row;
    }

    /** @return list<array{name:string}> */
    public function tables(): array
    {
        return array_values(array_filter(
            (new TableManager($this->pdo))->listTables(),
            static fn(array $row): bool => !str_starts_with((string)$row['name'], 'dataform_')
        ));
    }

    /** @return array<string,list<array<string,mixed>>> */
    public function tableColumns(): array
    {
        $reader = new SchemaReader($this->pdo);
        $result = [];
        foreach ($this->tables() as $table) {
            $name = (string)$table['name'];
            $result[$name] = $reader->columns($name);
        }
        return $result;
    }

    /** @return list<array<string,mixed>> */
    public function formsForTable(string $table): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, name, table_name FROM dataform_forms WHERE table_name = :table ORDER BY name"
        );
        $stmt->execute(['table' => $table]);
        return $stmt->fetchAll();
    }

    public function create(array $input): int
    {
        $data = $this->validate($input);
        $ownTransaction = !$this->pdo->inTransaction();
        if ($ownTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            if (
                $data['relation_type'] === 'many_to_many'
                && isset($input['create_junction'])
            ) {
                $this->createJunctionTable($data);
            }

            $stmt = $this->pdo->prepare(
                "INSERT INTO dataform_relations
                (name, source_table, source_field, relation_type, target_table,
                 target_value_column, target_label_column, junction_table,
                 junction_source_column, junction_target_column, widget_type,
                 empty_option_label)
                VALUES
                (:name, :source_table, :source_field, :relation_type, :target_table,
                 :target_value_column, :target_label_column, :junction_table,
                 :junction_source_column, :junction_target_column, :widget_type,
                 :empty_option_label)"
            );
            $stmt->execute($data);
            $id = (int)$this->pdo->lastInsertId();

            $formId = (int)($input['apply_form_id'] ?? 0);
            if ($formId > 0) {
                $this->applyToForm($id, $formId);
            }

            if ($ownTransaction) {
                $this->pdo->commit();
            }
            return $id;
        } catch (Throwable $e) {
            if ($ownTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }


    /** @return array{nodes:list<array<string,mixed>>,edges:list<array<string,mixed>>,width:int,height:int} */
    public function diagram(): array
    {
        $relations = array_values(array_filter(
            $this->all(),
            static fn(array $relation): bool => (int)$relation['is_active'] === 1
        ));

        $tableNames = [];
        foreach ($relations as $relation) {
            $tableNames[(string)$relation['source_table']] = true;
            $tableNames[(string)$relation['target_table']] = true;
            if ((string)($relation['junction_table'] ?? '') !== '') {
                $tableNames[(string)$relation['junction_table']] = true;
            }
        }

        $names = array_keys($tableNames);
        sort($names);
        $columns = 3;
        $nodeWidth = 250;
        $nodeHeight = 96;
        $gapX = 90;
        $gapY = 90;
        $nodes = [];
        $positions = [];

        foreach ($names as $index => $name) {
            $col = $index % $columns;
            $row = intdiv($index, $columns);
            $x = 40 + $col * ($nodeWidth + $gapX);
            $y = 40 + $row * ($nodeHeight + $gapY);
            $positions[$name] = ['x' => $x, 'y' => $y];
            $nodes[] = [
                'name' => $name,
                'x' => $x,
                'y' => $y,
                'width' => $nodeWidth,
                'height' => $nodeHeight,
            ];
        }

        $edges = [];
        foreach ($relations as $relation) {
            $source = (string)$relation['source_table'];
            $target = (string)$relation['target_table'];
            if (!isset($positions[$source], $positions[$target])) continue;
            $edges[] = [
                'source' => $source,
                'target' => $target,
                'source_x' => $positions[$source]['x'] + $nodeWidth / 2,
                'source_y' => $positions[$source]['y'] + $nodeHeight / 2,
                'target_x' => $positions[$target]['x'] + $nodeWidth / 2,
                'target_y' => $positions[$target]['y'] + $nodeHeight / 2,
                'label' => match ((string)$relation['relation_type']) {
                    'one_to_one' => '1:1',
                    'many_to_many' => 'n:m',
                    default => '1:n',
                },
                'name' => (string)$relation['name'],
            ];
        }

        $rows = max(1, (int)ceil(max(1, count($names)) / $columns));
        return [
            'nodes' => $nodes,
            'edges' => $edges,
            'width' => 40 + $columns * ($nodeWidth + $gapX),
            'height' => 40 + $rows * ($nodeHeight + $gapY),
        ];
    }

    public function update(int $id, array $input): void
    {
        $this->find($id);
        $data = $this->validate($input);
        $data['id'] = $id;
        $data['is_active'] = isset($input['is_active']) ? 1 : 0;

        $stmt = $this->pdo->prepare(
            "UPDATE dataform_relations SET
                name = :name,
                source_table = :source_table,
                source_field = :source_field,
                relation_type = :relation_type,
                target_table = :target_table,
                target_value_column = :target_value_column,
                target_label_column = :target_label_column,
                junction_table = :junction_table,
                junction_source_column = :junction_source_column,
                junction_target_column = :junction_target_column,
                widget_type = :widget_type,
                empty_option_label = :empty_option_label,
                is_active = :is_active
             WHERE id = :id"
        );
        $stmt->execute($data);
    }

    /** @return list<array<string,mixed>> */
    public function detectCandidates(): array
    {
        $reader = new SchemaReader($this->pdo);
        $tables = array_column($this->tables(), 'name');
        $existing = [];
        foreach ($this->all() as $relation) {
            $existing[(string)$relation['source_table'] . '.' . (string)$relation['source_field']] = true;
        }

        $candidates = [];
        foreach ($tables as $table) {
            $columns = $reader->columns((string)$table);

            foreach ($columns as $column) {
                $field = (string)$column['COLUMN_NAME'];
                if (!str_ends_with($field, '_id') || isset($existing[$table . '.' . $field])) {
                    continue;
                }

                $stem = substr($field, 0, -3);
                $target = $this->guessTargetTable($stem, $tables);
                if ($target === null || $target === $table) {
                    continue;
                }

                $targetColumns = $reader->columns($target);
                $targetPk = $reader->primaryKey($target);
                $label = $this->guessLabelColumn($targetColumns, (string)$targetPk['COLUMN_NAME']);

                $candidates[] = [
                    'candidate_key' => 'direct:' . $table . ':' . $field . ':' . $target,
                    'name' => $this->humanize($stem),
                    'source_table' => $table,
                    'source_field' => $field,
                    'relation_type' => 'one_to_many',
                    'target_table' => $target,
                    'target_value_column' => (string)$targetPk['COLUMN_NAME'],
                    'target_label_column' => $label,
                    'junction_table' => null,
                    'junction_source_column' => null,
                    'junction_target_column' => null,
                    'widget_type' => 'select',
                    'confidence' => 'hoch',
                    'reason' => 'Quellfeld endet auf _id und eine passende Zieltabelle wurde gefunden.',
                ];
            }

            $pkColumns = array_values(array_filter(
                $columns,
                static fn(array $column): bool => (string)$column['COLUMN_KEY'] === 'PRI'
            ));
            if (count($pkColumns) !== 2 || count($columns) > 5) {
                continue;
            }

            $left = $pkColumns[0];
            $right = $pkColumns[1];
            $leftName = (string)$left['COLUMN_NAME'];
            $rightName = (string)$right['COLUMN_NAME'];
            if (!str_ends_with($leftName, '_id') || !str_ends_with($rightName, '_id')) {
                continue;
            }

            $leftTable = $this->guessTargetTable(substr($leftName, 0, -3), $tables);
            $rightTable = $this->guessTargetTable(substr($rightName, 0, -3), $tables);
            if ($leftTable === null || $rightTable === null || $leftTable === $rightTable) {
                continue;
            }

            $virtualField = $this->singularize($rightTable) . '_selection';
            if (isset($existing[$leftTable . '.' . $virtualField])) {
                continue;
            }

            $targetPk = $reader->primaryKey($rightTable);
            $targetColumns = $reader->columns($rightTable);
            $candidates[] = [
                'candidate_key' => 'junction:' . $table . ':' . $leftTable . ':' . $rightTable,
                'name' => $this->humanize($rightTable),
                'source_table' => $leftTable,
                'source_field' => $virtualField,
                'relation_type' => 'many_to_many',
                'target_table' => $rightTable,
                'target_value_column' => (string)$targetPk['COLUMN_NAME'],
                'target_label_column' => $this->guessLabelColumn($targetColumns, (string)$targetPk['COLUMN_NAME']),
                'junction_table' => $table,
                'junction_source_column' => $leftName,
                'junction_target_column' => $rightName,
                'widget_type' => 'many_to_many',
                'confidence' => 'mittel',
                'reason' => 'Tabelle besitzt zwei Primärschlüsselspalten mit _id und ähnelt einer Zwischentabelle.',
            ];
        }

        return $candidates;
    }

    public function importCandidate(string $candidateKey): int
    {
        foreach ($this->detectCandidates() as $candidate) {
            if ((string)$candidate['candidate_key'] !== $candidateKey) {
                continue;
            }

            return $this->create([
                'name' => $candidate['name'],
                'source_table' => $candidate['source_table'],
                'source_field' => $candidate['source_field'],
                'relation_type' => $candidate['relation_type'],
                'target_table' => $candidate['target_table'],
                'target_value_column' => $candidate['target_value_column'],
                'target_label_column' => $candidate['target_label_column'],
                'junction_table' => $candidate['junction_table'],
                'junction_source_column' => $candidate['junction_source_column'],
                'junction_target_column' => $candidate['junction_target_column'],
                'widget_type' => $candidate['widget_type'],
                'empty_option_label' => 'Bitte auswählen',
            ]);
        }

        throw new RuntimeException('Der Erkennungsvorschlag ist nicht mehr verfügbar.');
    }

    /** @return list<array<string,mixed>> */
    public function audit(): array
    {
        $reader = new SchemaReader($this->pdo);
        $results = [];

        foreach ($this->all() as $relation) {
            $issues = [];
            try {
                $reader->assertTableExists((string)$relation['source_table']);
            } catch (Throwable) {
                $issues[] = 'Haupttabelle fehlt';
            }
            try {
                $reader->assertTableExists((string)$relation['target_table']);
            } catch (Throwable) {
                $issues[] = 'Zieltabelle fehlt';
            }

            if (!$issues) {
                $sourceColumns = array_column($reader->columns((string)$relation['source_table']), 'COLUMN_NAME');
                $targetColumns = array_column($reader->columns((string)$relation['target_table']), 'COLUMN_NAME');

                if (
                    (string)$relation['relation_type'] !== 'many_to_many'
                    && !in_array((string)$relation['source_field'], $sourceColumns, true)
                ) {
                    $issues[] = 'Quellfeld fehlt';
                }
                if (!in_array((string)$relation['target_value_column'], $targetColumns, true)) {
                    $issues[] = 'Wertspalte fehlt';
                }
                if (!in_array((string)$relation['target_label_column'], $targetColumns, true)) {
                    $issues[] = 'Anzeigespalte fehlt';
                }
            }

            if ((string)$relation['relation_type'] === 'many_to_many') {
                try {
                    $reader->assertTableExists((string)$relation['junction_table']);
                    $junctionColumns = array_column(
                        $reader->columns((string)$relation['junction_table']),
                        'COLUMN_NAME'
                    );
                    if (!in_array((string)$relation['junction_source_column'], $junctionColumns, true)) {
                        $issues[] = 'lokale Spalte der Zwischentabelle fehlt';
                    }
                    if (!in_array((string)$relation['junction_target_column'], $junctionColumns, true)) {
                        $issues[] = 'Zielspalte der Zwischentabelle fehlt';
                    }
                } catch (Throwable) {
                    $issues[] = 'Zwischentabelle fehlt';
                }
            }

            $formStmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM dataform_fields f
                 INNER JOIN dataform_forms d ON d.id = f.form_id
                 WHERE d.table_name = :source_table
                   AND f.column_name = :source_field
                   AND f.relation_table = :target_table"
            );
            $formStmt->execute([
                'source_table' => $relation['source_table'],
                'source_field' => $relation['source_field'],
                'target_table' => $relation['target_table'],
            ]);

            $results[] = [
                'relation' => $relation,
                'status' => $issues ? 'fehlerhaft' : ((int)$relation['is_active'] === 1 ? 'gültig' : 'inaktiv'),
                'issues' => $issues,
                'applied_forms' => (int)$formStmt->fetchColumn(),
            ];
        }

        return $results;
    }

    private function guessTargetTable(string $stem, array $tables): ?string
    {
        $variants = array_unique([
            $stem,
            $stem . 's',
            $stem . 'es',
            rtrim($stem, 's'),
        ]);
        foreach ($variants as $variant) {
            if (in_array($variant, $tables, true)) {
                return $variant;
            }
        }
        return null;
    }

    /** @param list<array<string,mixed>> $columns */
    private function guessLabelColumn(array $columns, string $primary): string
    {
        $preferred = ['name', 'title', 'label', 'bezeichnung', 'lastname', 'username'];
        $names = array_column($columns, 'COLUMN_NAME');
        foreach ($preferred as $name) {
            if (in_array($name, $names, true)) {
                return $name;
            }
        }
        foreach ($columns as $column) {
            $name = (string)$column['COLUMN_NAME'];
            $type = strtolower((string)$column['DATA_TYPE']);
            if ($name !== $primary && in_array($type, ['varchar', 'char', 'text'], true)) {
                return $name;
            }
        }
        return $primary;
    }

    private function singularize(string $value): string
    {
        if (str_ends_with($value, 'ies')) {
            return substr($value, 0, -3) . 'y';
        }
        return str_ends_with($value, 's') ? substr($value, 0, -1) : $value;
    }

    private function humanize(string $value): string
    {
        return mb_convert_case(str_replace('_', ' ', $value), MB_CASE_TITLE, 'UTF-8');
    }

    public function applyToForm(int $relationId, int $formId): void
    {
        $relation = $this->find($relationId);

        $formStmt = $this->pdo->prepare(
            "SELECT * FROM dataform_forms WHERE id = :id"
        );
        $formStmt->execute(['id' => $formId]);
        $form = $formStmt->fetch();
        if (!is_array($form)) {
            throw new RuntimeException('Die ausgewählte DataForm wurde nicht gefunden.');
        }
        if ((string)$form['table_name'] !== (string)$relation['source_table']) {
            throw new RuntimeException('Die DataForm gehört nicht zur Haupttabelle der Beziehung.');
        }

        $widget = (string)$relation['relation_type'] === 'many_to_many'
            ? 'many_to_many'
            : (string)$relation['widget_type'];

        $fieldStmt = $this->pdo->prepare(
            "SELECT * FROM dataform_fields
             WHERE form_id = :form_id AND column_name = :column_name LIMIT 1"
        );
        $fieldStmt->execute([
            'form_id' => $formId,
            'column_name' => $relation['source_field'],
        ]);
        $field = $fieldStmt->fetch();

        $params = [
            'form_id' => $formId,
            'column_name' => $relation['source_field'],
            'label' => $relation['name'],
            'widget_type' => $widget,
            'relation_table' => $relation['target_table'],
            'relation_value_column' => $relation['target_value_column'],
            'relation_label_column' => $relation['target_label_column'],
            'empty_option_label' => $relation['empty_option_label'],
            'junction_table' => $relation['junction_table'],
            'junction_local_column' => $relation['junction_source_column'],
            'junction_target_column' => $relation['junction_target_column'],
        ];

        if (is_array($field)) {
            $params['id'] = $field['id'];
            $update = $this->pdo->prepare(
                "UPDATE dataform_fields SET
                    label = :label,
                    widget_type = :widget_type,
                    relation_table = :relation_table,
                    relation_value_column = :relation_value_column,
                    relation_label_column = :relation_label_column,
                    empty_option_label = :empty_option_label,
                    junction_table = :junction_table,
                    junction_local_column = :junction_local_column,
                    junction_target_column = :junction_target_column,
                    is_visible = 1
                 WHERE id = :id AND form_id = :form_id"
            );
            $update->execute($params);
            return;
        }

        if ((string)$relation['relation_type'] !== 'many_to_many') {
            throw new RuntimeException(
                'Das Quellfeld existiert nicht in der DataForm. Nur n:m-Beziehungen dürfen ein virtuelles Formularfeld anlegen.'
            );
        }

        $sortStmt = $this->pdo->prepare(
            "SELECT COALESCE(MAX(sort_order), -1) + 1 FROM dataform_fields WHERE form_id = :form_id"
        );
        $sortStmt->execute(['form_id' => $formId]);
        $sortOrder = (int)$sortStmt->fetchColumn();

        $insert = $this->pdo->prepare(
            "INSERT INTO dataform_fields
            (form_id, column_name, label, widget_type, is_required, is_visible,
             is_readonly, sort_order, relation_table, relation_value_column,
             relation_label_column, empty_option_label, junction_table,
             junction_local_column, junction_target_column)
            VALUES
            (:form_id, :column_name, :label, :widget_type, 0, 1, 0, :sort_order,
             :relation_table, :relation_value_column, :relation_label_column,
             :empty_option_label, :junction_table, :junction_local_column,
             :junction_target_column)"
        );
        $params['sort_order'] = $sortOrder;
        $insert->execute($params);
    }

    public function delete(int $id): void
    {
        $this->find($id);
        $stmt = $this->pdo->prepare("DELETE FROM dataform_relations WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    /** @return array<string,mixed> */
    private function validate(array $input): array
    {
        $name = trim((string)($input['name'] ?? ''));
        $sourceTable = $this->identifier($input['source_table'] ?? '', 'Haupttabelle');
        $sourceField = $this->identifier($input['source_field'] ?? '', 'Quellfeld');
        $type = (string)($input['relation_type'] ?? '');
        $targetTable = $this->identifier($input['target_table'] ?? '', 'Zieltabelle');
        $targetValue = $this->identifier($input['target_value_column'] ?? '', 'Wertspalte');
        $targetLabel = $this->identifier($input['target_label_column'] ?? '', 'Anzeigespalte');

        if ($name === '' || mb_strlen($name) > 150) {
            throw new RuntimeException('Die Bezeichnung ist erforderlich und darf höchstens 150 Zeichen enthalten.');
        }
        if (!in_array($type, ['one_to_one', 'one_to_many', 'many_to_many'], true)) {
            throw new RuntimeException('Der Beziehungstyp ist ungültig.');
        }

        $reader = new SchemaReader($this->pdo);
        $reader->assertTableExists($sourceTable);
        $reader->assertTableExists($targetTable);

        $sourceColumns = array_column($reader->columns($sourceTable), 'COLUMN_NAME');
        $targetColumns = array_column($reader->columns($targetTable), 'COLUMN_NAME');

        if ($type !== 'many_to_many' && !in_array($sourceField, $sourceColumns, true)) {
            throw new RuntimeException('Das Quellfeld existiert nicht in der Haupttabelle.');
        }
        if (!in_array($targetValue, $targetColumns, true) || !in_array($targetLabel, $targetColumns, true)) {
            throw new RuntimeException('Wert- oder Anzeigespalte existiert nicht in der Zieltabelle.');
        }

        $junctionTable = null;
        $junctionSource = null;
        $junctionTarget = null;
        if ($type === 'many_to_many') {
            $junctionTable = $this->identifier($input['junction_table'] ?? '', 'Zwischentabelle');
            $junctionSource = $this->identifier($input['junction_source_column'] ?? '', 'lokale Schlüsselspalte');
            $junctionTarget = $this->identifier($input['junction_target_column'] ?? '', 'Zielschlüsselspalte');

            if (!isset($input['create_junction'])) {
                $reader->assertTableExists($junctionTable);
                $junctionColumns = array_column($reader->columns($junctionTable), 'COLUMN_NAME');
                if (!in_array($junctionSource, $junctionColumns, true) || !in_array($junctionTarget, $junctionColumns, true)) {
                    throw new RuntimeException('Die Schlüsselspalten existieren nicht in der Zwischentabelle.');
                }
            }
        }

        $widget = (string)($input['widget_type'] ?? 'select');
        $allowedWidgets = $type === 'many_to_many'
            ? ['many_to_many']
            : ['select', 'radio'];
        if (!in_array($widget, $allowedWidgets, true)) {
            $widget = $type === 'many_to_many' ? 'many_to_many' : 'select';
        }

        return [
            'name' => $name,
            'source_table' => $sourceTable,
            'source_field' => $sourceField,
            'relation_type' => $type,
            'target_table' => $targetTable,
            'target_value_column' => $targetValue,
            'target_label_column' => $targetLabel,
            'junction_table' => $junctionTable,
            'junction_source_column' => $junctionSource,
            'junction_target_column' => $junctionTarget,
            'widget_type' => $widget,
            'empty_option_label' => $this->nullableText($input['empty_option_label'] ?? null),
        ];
    }

    private function createJunctionTable(array $data): void
    {
        $reader = new SchemaReader($this->pdo);
        $sourcePk = $reader->primaryKey((string)$data['source_table']);
        $targetColumns = $reader->columns((string)$data['target_table']);
        $target = null;
        foreach ($targetColumns as $column) {
            if ((string)$column['COLUMN_NAME'] === (string)$data['target_value_column']) {
                $target = $column;
                break;
            }
        }
        if (!is_array($target)) {
            throw new RuntimeException('Der Typ der Zielspalte konnte nicht bestimmt werden.');
        }

        $sourceType = $this->safeSqlType((string)$sourcePk['COLUMN_TYPE']);
        $targetType = $this->safeSqlType((string)$target['COLUMN_TYPE']);

        $sql = 'CREATE TABLE ' . $this->quote((string)$data['junction_table']) . ' ('
             . $this->quote((string)$data['junction_source_column']) . ' ' . $sourceType . ' NOT NULL, '
             . $this->quote((string)$data['junction_target_column']) . ' ' . $targetType . ' NOT NULL, '
             . 'PRIMARY KEY ('
             . $this->quote((string)$data['junction_source_column']) . ', '
             . $this->quote((string)$data['junction_target_column']) . ')'
             . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->pdo->exec($sql);
    }

    private function safeSqlType(string $type): string
    {
        if (!preg_match('/^(tinyint|smallint|mediumint|int|bigint|char|varchar)\s*(\(\d+\))?\s*(unsigned)?$/i', trim($type))) {
            throw new RuntimeException('Der Schlüsseltyp kann nicht sicher für die Zwischentabelle übernommen werden.');
        }
        return trim($type);
    }

    private function identifier(mixed $value, string $label): string
    {
        $value = trim((string)$value);
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $value)) {
            throw new RuntimeException($label . ' enthält einen ungültigen SQL-Bezeichner.');
        }
        return $value;
    }

    private function nullableText(mixed $value): ?string
    {
        $value = trim((string)$value);
        return $value === '' ? null : mb_substr($value, 0, 150);
    }

    private function quote(string $identifier): string
    {
        return '`' . $this->identifier($identifier, 'SQL-Bezeichner') . '`';
    }
}
