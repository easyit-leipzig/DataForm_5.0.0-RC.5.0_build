<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use PDO;
use RuntimeException;
use Throwable;

final class ManyToManyManager
{
    public function __construct(private PDO $pdo) {}

    /** @return list<array{value:string,label:string}> */
    public function options(array $field): array
    {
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
            throw new RuntimeException('Die n:m-Relation verweist auf nicht vorhandene Zielspalten.');
        }

        $sql = 'SELECT ' . $this->quote($valueColumn) . ' AS relation_value, '
             . $this->quote($labelColumn) . ' AS relation_label'
             . ' FROM ' . $this->quote($table)
             . ' ORDER BY ' . $this->quote($labelColumn) . ' ASC LIMIT 2000';

        return array_map(
            static fn(array $row): array => [
                'value' => (string)$row['relation_value'],
                'label' => (string)$row['relation_label'],
            ],
            $this->pdo->query($sql)->fetchAll()
        );
    }

    /** @return list<string> */
    public function selected(array $field, string|int $recordId): array
    {
        $this->assertConfiguration($field);

        $sql = 'SELECT ' . $this->quote((string)$field['junction_target_column'])
             . ' FROM ' . $this->quote((string)$field['junction_table'])
             . ' WHERE ' . $this->quote((string)$field['junction_local_column']) . ' = :record_id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['record_id' => $recordId]);

        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function sync(array $field, string|int $recordId, mixed $submitted): void
    {
        $this->assertConfiguration($field);

        $values = is_array($submitted)
            ? array_values(array_unique(array_map('strval', $submitted)))
            : [];

        $allowed = array_column($this->options($field), 'value');
        foreach ($values as $value) {
            if (!in_array($value, $allowed, true)) {
                throw new RuntimeException('Die n:m-Auswahl enthält einen ungültigen Zielwert.');
            }
        }

        $ownTransaction = !$this->pdo->inTransaction();
        if ($ownTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $delete = $this->pdo->prepare(
                'DELETE FROM ' . $this->quote((string)$field['junction_table'])
                . ' WHERE ' . $this->quote((string)$field['junction_local_column']) . ' = :record_id'
            );
            $delete->execute(['record_id' => $recordId]);

            if ($values) {
                $insert = $this->pdo->prepare(
                    'INSERT INTO ' . $this->quote((string)$field['junction_table'])
                    . ' (' . $this->quote((string)$field['junction_local_column'])
                    . ', ' . $this->quote((string)$field['junction_target_column'])
                    . ') VALUES (:record_id, :target_id)'
                );

                foreach ($values as $value) {
                    $insert->execute([
                        'record_id' => $recordId,
                        'target_id' => $value,
                    ]);
                }
            }

            if ($ownTransaction) {
                $this->pdo->commit();
            }
        } catch (Throwable $e) {
            if ($ownTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function deleteForRecord(array $field, string|int $recordId): void
    {
        $this->assertConfiguration($field);
        $stmt = $this->pdo->prepare(
            'DELETE FROM ' . $this->quote((string)$field['junction_table'])
            . ' WHERE ' . $this->quote((string)$field['junction_local_column']) . ' = :record_id'
        );
        $stmt->execute(['record_id' => $recordId]);
    }

    private function assertConfiguration(array $field): void
    {
        foreach ([
            'relation_table',
            'relation_value_column',
            'relation_label_column',
            'junction_table',
            'junction_local_column',
            'junction_target_column',
        ] as $key) {
            if (trim((string)($field[$key] ?? '')) === '') {
                throw new RuntimeException('Die n:m-Relation ist unvollständig konfiguriert.');
            }
        }

        $reader = new SchemaReader($this->pdo);
        $reader->assertTableExists((string)$field['relation_table']);
        $reader->assertTableExists((string)$field['junction_table']);

        $junctionColumns = array_column(
            $reader->columns((string)$field['junction_table']),
            'COLUMN_NAME'
        );

        foreach (['junction_local_column', 'junction_target_column'] as $key) {
            if (!in_array((string)$field[$key], $junctionColumns, true)) {
                throw new RuntimeException('Eine konfigurierte Spalte der Zwischentabelle existiert nicht.');
            }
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
