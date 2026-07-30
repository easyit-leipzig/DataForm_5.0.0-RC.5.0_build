<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use PDO;
use RuntimeException;

final class PackageDependencyResolver
{
    public function __construct(private PDO $pdo) {}

    /**
     * @return array{
     *   root_table:string,
     *   max_depth:int,
     *   tables:list<array<string,mixed>>,
     *   forms:list<array<string,mixed>>,
     *   relations:list<array<string,mixed>>,
     *   cycles:list<array{from:string,to:string}>
     * }
     */
    public function resolve(
        int $formId,
        int $maxDepth = 5,
        bool $includeData = false,
        int $rowLimit = 500
    ): array {
        $maxDepth = max(0, min(12, $maxDepth));
        $rowLimit = max(1, min(5000, $rowLimit));

        $rootForm = $this->formById($formId);
        $rootTable = $this->identifier((string)$rootForm['table_name']);

        $queue = [[$rootTable, 0, 'root', null]];
        $visited = [];
        $tables = [];
        $forms = [];
        $relations = [];
        $cycles = [];

        while ($queue !== []) {
            [$table, $depth, $reason, $parent] = array_shift($queue);
            $table = $this->identifier((string)$table);

            if (isset($visited[$table])) {
                if ($parent !== null) {
                    $cycles[] = ['from' => (string)$parent, 'to' => $table];
                }
                continue;
            }
            $visited[$table] = true;

            if (!$this->tableExists($table)) {
                $tables[] = [
                    'name' => $table,
                    'depth' => $depth,
                    'reason' => $reason,
                    'parent' => $parent,
                    'exists' => false,
                    'create_sql' => null,
                    'data' => [],
                ];
                continue;
            }

            $tableItem = [
                'name' => $table,
                'depth' => $depth,
                'reason' => $reason,
                'parent' => $parent,
                'exists' => true,
                'create_sql' => $this->createTableSql($table),
                'data' => $includeData ? $this->rows($table, $rowLimit) : [],
            ];
            $tables[] = $tableItem;

            foreach ($this->formsByTable($table) as $form) {
                $fields = $this->fields((int)$form['id']);
                $forms[(int)$form['id']] = [
                    'form' => $this->clean($form, ['created_at','updated_at']),
                    'fields' => array_map(
                        fn(array $field): array => $this->clean($field, ['created_at','updated_at']),
                        $fields
                    ),
                    'depth' => $depth,
                ];

                if ($depth >= $maxDepth) {
                    continue;
                }

                foreach ($fields as $field) {
                    $relationTable = trim((string)($field['relation_table'] ?? ''));
                    if ($relationTable !== '') {
                        $queue[] = [
                            $this->identifier($relationTable),
                            $depth + 1,
                            'field_relation',
                            $table,
                        ];
                    }

                    $junctionTable = trim((string)($field['junction_table'] ?? ''));
                    if ($junctionTable !== '') {
                        $queue[] = [
                            $this->identifier($junctionTable),
                            $depth + 1,
                            'junction_table',
                            $table,
                        ];
                    }
                }
            }

            foreach ($this->relationsForTable($table) as $relation) {
                $key = implode('|', [
                    (string)$relation['source_table'],
                    (string)$relation['source_field'],
                    (string)$relation['target_table'],
                    (string)($relation['junction_table'] ?? ''),
                ]);
                $relations[$key] = $this->clean($relation, ['id','created_at','updated_at']);

                if ($depth >= $maxDepth) {
                    continue;
                }

                foreach ([
                    'source_table' => 'relation_source',
                    'target_table' => 'relation_target',
                    'junction_table' => 'relation_junction',
                ] as $column => $nextReason) {
                    $next = trim((string)($relation[$column] ?? ''));
                    if ($next !== '' && $next !== $table) {
                        $queue[] = [
                            $this->identifier($next),
                            $depth + 1,
                            $nextReason,
                            $table,
                        ];
                    }
                }
            }
        }

        usort($tables, static function (array $a, array $b): int {
            $depth = ((int)$b['depth']) <=> ((int)$a['depth']);
            return $depth !== 0 ? $depth : strcmp((string)$a['name'], (string)$b['name']);
        });

        return [
            'root_table' => $rootTable,
            'max_depth' => $maxDepth,
            'tables' => array_values($tables),
            'forms' => array_values($forms),
            'relations' => array_values($relations),
            'cycles' => array_values($cycles),
        ];
    }

    private function formById(int $id): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM dataform_forms WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            throw new RuntimeException('Die DataForm wurde nicht gefunden.');
        }
        return $row;
    }

    private function formsByTable(string $table): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM dataform_forms WHERE table_name = ? ORDER BY id"
        );
        $stmt->execute([$table]);
        return $stmt->fetchAll();
    }

    private function fields(int $formId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM dataform_fields WHERE form_id = ? ORDER BY sort_order,id"
        );
        $stmt->execute([$formId]);
        return $stmt->fetchAll();
    }

    private function relationsForTable(string $table): array
    {
        if (!$this->tableExists('dataform_relations')) {
            return [];
        }
        $stmt = $this->pdo->prepare(
            "SELECT * FROM dataform_relations
             WHERE source_table = ?
                OR target_table = ?
                OR junction_table = ?
             ORDER BY id"
        );
        $stmt->execute([$table,$table,$table]);
        return $stmt->fetchAll();
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?"
        );
        $stmt->execute([$table]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function createTableSql(string $table): string
    {
        $row = $this->pdo->query("SHOW CREATE TABLE `{$table}`")->fetch();
        if (!is_array($row)) {
            throw new RuntimeException("CREATE TABLE für {$table} konnte nicht gelesen werden.");
        }
        $sql = (string)(array_values($row)[1] ?? '');
        if ($sql === '') {
            throw new RuntimeException("CREATE TABLE für {$table} ist leer.");
        }
        return $sql;
    }

    private function rows(string $table, int $limit): array
    {
        return $this->pdo->query(
            "SELECT * FROM `{$table}` LIMIT {$limit}"
        )->fetchAll();
    }

    private function clean(array $row, array $remove): array
    {
        foreach ($remove as $key) {
            unset($row[$key]);
        }
        return $row;
    }

    private function identifier(string $value): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $value)) {
            throw new RuntimeException('Ungültiger SQL-Bezeichner: ' . $value);
        }
        return $value;
    }
}
