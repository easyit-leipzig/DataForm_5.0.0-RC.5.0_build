<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use PDO;
use RuntimeException;

final class RelationManager
{
    public function __construct(private PDO $pdo) {}

    /** @return list<array{name:string}> */
    public function tables(): array
    {
        return array_values(array_filter(
            (new TableManager($this->pdo))->listTables(),
            static fn(array $row): bool => !str_starts_with((string)$row['name'], 'dataform_')
        ));
    }

    /** @return list<array<string,mixed>> */
    public function columns(string $table): array
    {
        return (new SchemaReader($this->pdo))->columns($table);
    }

    /** @return list<array{value:string,label:string}> */
    public function options(array $field, mixed $parentValue = null): array
    {
        if (!in_array((string)$field['widget_type'], ['select', 'multiselect'], true)) {
            return [];
        }

        $table = trim((string)($field['relation_table'] ?? ''));
        $valueColumn = trim((string)($field['relation_value_column'] ?? ''));
        $labelColumn = trim((string)($field['relation_label_column'] ?? ''));

        if ($table === '' || $valueColumn === '' || $labelColumn === '') {
            return [];
        }

        $reader = new SchemaReader($this->pdo);
        $reader->assertTableExists($table);
        $columns = array_column($reader->columns($table), 'COLUMN_NAME');
        if (!in_array($valueColumn, $columns, true) || !in_array($labelColumn, $columns, true)) {
            throw new RuntimeException('Die konfigurierte Relation verweist auf nicht vorhandene Spalten.');
        }

        $dependencyColumn = trim((string)($field['dependency_filter_column'] ?? ''));
        $params = [];
        $where = '';

        if ($dependencyColumn !== '' && $parentValue !== null && (string)$parentValue !== '') {
            if (!in_array($dependencyColumn, $columns, true)) {
                throw new RuntimeException('Die Filterspalte des abhängigen Auswahlfeldes existiert nicht.');
            }
            $where = ' WHERE ' . $this->quote($dependencyColumn) . ' = :parent_value';
            $params['parent_value'] = (string)$parentValue;
        } elseif ($dependencyColumn !== '') {
            return [];
        }

        $sql = 'SELECT ' . $this->quote($valueColumn) . ' AS relation_value, '
             . $this->quote($labelColumn) . ' AS relation_label'
             . ' FROM ' . $this->quote($table)
             . $where
             . ' ORDER BY ' . $this->quote($labelColumn) . ' ASC LIMIT 1000';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(
            static fn(array $row): array => [
                'value' => (string)$row['relation_value'],
                'label' => (string)$row['relation_label'],
            ],
            $rows
        );
    }

    public function validateValue(array $field, string|array|null $value): string|array|null
    {
        $options = $this->options($field);
        $allowed = array_column($options, 'value');

        if ((string)$field['widget_type'] === 'multiselect') {
            $values = is_array($value) ? array_values(array_unique(array_map('strval', $value))) : [];
            foreach ($values as $item) {
                if (!in_array($item, $allowed, true)) {
                    throw new RuntimeException('Die Mehrfachauswahl enthält einen ungültigen Relationswert.');
                }
            }
            return $values;
        }

        $scalar = $value === null ? '' : trim((string)$value);
        if ($scalar === '') {
            return null;
        }
        if (!in_array($scalar, $allowed, true)) {
            throw new RuntimeException('Die Auswahl enthält einen ungültigen Relationswert.');
        }
        return $scalar;
    }

    public function displayValue(array $field, mixed $stored): string
    {
        if (!in_array((string)$field['widget_type'], ['select', 'multiselect'], true)) {
            return $stored === null ? 'NULL' : (string)$stored;
        }

        $map = [];
        foreach ($this->options($field) as $option) {
            $map[$option['value']] = $option['label'];
        }

        if ((string)$field['widget_type'] === 'multiselect') {
            $values = is_array($stored) ? $stored : json_decode((string)$stored, true);
            if (!is_array($values)) {
                return '';
            }
            return implode(', ', array_map(
                static fn(mixed $value): string => $map[(string)$value] ?? ('#' . (string)$value),
                $values
            ));
        }

        if ($stored === null || $stored === '') {
            return '';
        }
        return $map[(string)$stored] ?? ('#' . (string)$stored);
    }

    private function quote(string $identifier): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $identifier)) {
            throw new RuntimeException('Ungültiger SQL-Bezeichner.');
        }
        return '`' . $identifier . '`';
    }
}
