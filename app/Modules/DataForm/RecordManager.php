<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use PDO;
use RuntimeException;

final class RecordManager
{
    public function __construct(private PDO $pdo) {}

    public function insert(array $form, array $fields, array $input): int
    {
        [$table, $columns] = $this->schema((string)$form['table_name']);
        [$names, $values, $params] = $this->buildValues($fields, $input, $columns);

        if (!$names) {
            throw new RuntimeException('Die DataForm enthält keine speicherbaren Felder.');
        }

        $sql = 'INSERT INTO ' . $this->quote($table)
             . ' (' . implode(', ', $names) . ') VALUES (' . implode(', ', $values) . ')';
        $stmt = $this->pdo->prepare($sql);
        $this->bind($stmt, $params);
        $stmt->execute();

        $recordId = (int)$this->pdo->lastInsertId();
        foreach ($fields as $field) {
            if ((string)$field['widget_type'] === 'many_to_many') {
                (new ManyToManyManager($this->pdo))->sync(
                    $field,
                    $recordId,
                    $input[(string)$field['column_name']] ?? []
                );
            }
        }

        return $recordId;
    }

    /**
     * @return array{records:list<array<string,mixed>>,total:int,page:int,pages:int,per_page:int}
     */
    public function paginate(array $form, array $fields, int $page = 1, int $perPage = 20, string $search = ''): array
    {
        $table = (string)$form['table_name'];
        $reader = new SchemaReader($this->pdo);
        $reader->assertTableExists($table);
        $primary = (string)$reader->primaryKey($table)['COLUMN_NAME'];

        $page = max(1, $page);
        $perPage = min(100, max(5, $perPage));
        $offset = ($page - 1) * $perPage;

        $displayColumns = [$primary];
        $searchColumns = [];
        foreach ($fields as $field) {
            $column = (string)$field['column_name'];
            if ((bool)$field['is_visible'] && !in_array($column, $displayColumns, true)) {
                $displayColumns[] = $column;
            }
            if ((bool)$field['is_visible'] && !in_array((string)$field['widget_type'], ['hidden', 'checkbox'], true)) {
                $searchColumns[] = $column;
            }
        }

        $where = '';
        $params = [];
        if ($search !== '' && $searchColumns) {
            $parts = [];
            foreach ($searchColumns as $index => $column) {
                $key = ':search' . $index;
                $parts[] = 'CAST(' . $this->quote($column) . ' AS CHAR) LIKE ' . $key;
                $params[$key] = '%' . $search . '%';
            }
            $where = ' WHERE ' . implode(' OR ', $parts);
        }

        $count = $this->pdo->prepare(
            'SELECT COUNT(*) FROM ' . $this->quote($table) . $where
        );
        $this->bind($count, $params);
        $count->execute();
        $total = (int)$count->fetchColumn();
        $pages = max(1, (int)ceil($total / $perPage));
        if ($page > $pages) {
            $page = $pages;
            $offset = ($page - 1) * $perPage;
        }

        $select = implode(', ', array_map(fn(string $c): string => $this->quote($c), $displayColumns));
        $sql = 'SELECT ' . $select
             . ' FROM ' . $this->quote($table)
             . $where
             . ' ORDER BY ' . $this->quote($primary) . ' DESC'
             . ' LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        $this->bind($stmt, $params);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'records' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
        ];
    }

    /** @return array<string,mixed> */
    public function find(array $form, int|string $recordId): array
    {
        $table = (string)$form['table_name'];
        $reader = new SchemaReader($this->pdo);
        $primary = (string)$reader->primaryKey($table)['COLUMN_NAME'];

        $stmt = $this->pdo->prepare(
            'SELECT * FROM ' . $this->quote($table)
            . ' WHERE ' . $this->quote($primary) . ' = :id LIMIT 1'
        );
        $stmt->execute(['id' => $recordId]);
        $record = $stmt->fetch();

        if (!is_array($record)) {
            throw new RuntimeException('Der Datensatz wurde nicht gefunden.');
        }

        return $record;
    }

    public function update(array $form, array $fields, int|string $recordId, array $input): void
    {
        [$table, $columns] = $this->schema((string)$form['table_name']);
        $reader = new SchemaReader($this->pdo);
        $primary = (string)$reader->primaryKey($table)['COLUMN_NAME'];
        $this->find($form, $recordId);

        [$names, , $params] = $this->buildValues($fields, $input, $columns);
        $assignments = [];
        foreach ($names as $index => $quotedName) {
            $assignments[] = $quotedName . ' = :v' . $index;
        }

        if (!$assignments) {
            throw new RuntimeException('Die DataForm enthält keine änderbaren Felder.');
        }

        $sql = 'UPDATE ' . $this->quote($table)
             . ' SET ' . implode(', ', $assignments)
             . ' WHERE ' . $this->quote($primary) . ' = :record_id';

        $stmt = $this->pdo->prepare($sql);
        $this->bind($stmt, $params);
        $stmt->bindValue(':record_id', $recordId);
        $stmt->execute();

        foreach ($fields as $field) {
            if ((string)$field['widget_type'] === 'many_to_many') {
                (new ManyToManyManager($this->pdo))->sync(
                    $field,
                    $recordId,
                    $input[(string)$field['column_name']] ?? []
                );
            }
        }
    }

    public function delete(array $form, int|string $recordId): void
    {
        $table = (string)$form['table_name'];
        $reader = new SchemaReader($this->pdo);
        $primary = (string)$reader->primaryKey($table)['COLUMN_NAME'];
        $this->find($form, $recordId);

        $formManager = new FormManager($this->pdo);
        foreach ($formManager->fields((int)$form['id']) as $field) {
            if ((string)$field['widget_type'] === 'many_to_many') {
                (new ManyToManyManager($this->pdo))->deleteForRecord($field, $recordId);
            }
        }

        $stmt = $this->pdo->prepare(
            'DELETE FROM ' . $this->quote($table)
            . ' WHERE ' . $this->quote($primary) . ' = :id'
        );
        $stmt->execute(['id' => $recordId]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Der Datensatz konnte nicht eindeutig gelöscht werden.');
        }
    }

    /** @return array{0:string,1:array<string,array<string,mixed>>} */
    private function schema(string $table): array
    {
        $reader = new SchemaReader($this->pdo);
        $columns = [];
        foreach ($reader->columns($table) as $column) {
            $columns[(string)$column['COLUMN_NAME']] = $column;
        }
        return [$table, $columns];
    }

    /**
     * @return array{0:list<string>,1:list<string>,2:array<string,mixed>}
     */
    private function buildValues(array $fields, array $input, array $columns): array
    {
        $names = [];
        $values = [];
        $params = [];

        foreach ($fields as $field) {
            if (!(bool)$field['is_visible'] || (bool)$field['is_readonly']) {
                continue;
            }

            $column = (string)$field['column_name'];
            $widget = (string)$field['widget_type'];

            if ($widget === 'many_to_many') {
                continue;
            }

            if (!isset($columns[$column])) {
                continue;
            }
            if ($widget === 'checkbox') {
                $raw = isset($input[$column]) ? '1' : '0';
            } elseif ($widget === 'multiselect') {
                $raw = is_array($input[$column] ?? null) ? $input[$column] : [];
            } else {
                $raw = trim((string)($input[$column] ?? ''));
            }

            $isEmpty = is_array($raw) ? count($raw) === 0 : $raw === '';
            if ((bool)$field['is_required'] && $isEmpty) {
                throw new RuntimeException('Das Feld „' . $field['label'] . '“ ist erforderlich.');
            }

            if ($isEmpty && (string)$columns[$column]['IS_NULLABLE'] === 'YES') {
                $value = null;
            } elseif ($isEmpty && $columns[$column]['COLUMN_DEFAULT'] !== null) {
                continue;
            } elseif (in_array($widget, ['select', 'multiselect'], true)) {
                $validated = (new RelationManager($this->pdo))->validateValue($field, $raw);
                $value = $widget === 'multiselect'
                    ? json_encode($validated ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                    : $validated;
            } else {
                $value = $this->normalize($widget, (string)$raw, (string)$field['label']);
            }

            $names[] = $this->quote($column);
            $placeholder = ':v' . count($params);
            $values[] = $placeholder;
            $params[$placeholder] = $value;
        }

        return [$names, $values, $params];
    }

    private function normalize(string $widget, string $value, string $label): mixed
    {
        return match ($widget) {
            'number' => filter_var($value, FILTER_VALIDATE_INT) !== false
                ? (int)$value
                : throw new RuntimeException("„{$label}“ muss eine ganze Zahl sein."),
            'decimal' => is_numeric(str_replace(',', '.', $value))
                ? str_replace(',', '.', $value)
                : throw new RuntimeException("„{$label}“ muss eine Dezimalzahl sein."),
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL)
                ? $value
                : throw new RuntimeException("„{$label}“ enthält keine gültige E-Mail-Adresse."),
            'url' => filter_var($value, FILTER_VALIDATE_URL)
                ? $value
                : throw new RuntimeException("„{$label}“ enthält keine gültige URL."),
            'date' => $this->validDate($value, 'Y-m-d', $label),
            'datetime-local' => $this->dateTime($value, $label),
            'checkbox' => $value === '1' ? 1 : 0,
            default => $value,
        };
    }

    private function validDate(string $value, string $format, string $label): string
    {
        $date = \DateTimeImmutable::createFromFormat('!' . $format, $value);
        if (!$date || $date->format($format) !== $value) {
            throw new RuntimeException("„{$label}“ enthält kein gültiges Datum.");
        }
        return $value;
    }

    private function dateTime(string $value, string $label): string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        if (!$date) {
            throw new RuntimeException("„{$label}“ enthält kein gültiges Datum mit Uhrzeit.");
        }
        return $date->format('Y-m-d H:i:s');
    }

    private function bind(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
    }

    private function quote(string $identifier): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $identifier)) {
            throw new RuntimeException('Ungültiger SQL-Bezeichner.');
        }
        return '`' . $identifier . '`';
    }
}
