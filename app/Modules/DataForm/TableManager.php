<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use PDO;
use RuntimeException;
use Throwable;

final class TableManager
{
    public function __construct(private PDO $pdo) {}

    /**
     * @return list<array{name:string,engine:string,collation:string,rows:int,forms:int}>
     */
    public function listTables(): array
    {
        $sql = "SELECT t.TABLE_NAME, t.ENGINE, t.TABLE_COLLATION, t.TABLE_ROWS,
                       (SELECT COUNT(*) FROM dataform_forms f WHERE f.table_name = t.TABLE_NAME) AS FORM_COUNT
                FROM information_schema.TABLES t
                WHERE t.TABLE_SCHEMA = DATABASE()
                ORDER BY t.TABLE_NAME";
        $rows = $this->pdo->query($sql)->fetchAll();

        return array_map(static fn(array $row): array => [
            'name' => (string)$row['TABLE_NAME'],
            'engine' => (string)($row['ENGINE'] ?? ''),
            'collation' => (string)($row['TABLE_COLLATION'] ?? ''),
            'rows' => (int)($row['TABLE_ROWS'] ?? 0),
            'forms' => (int)($row['FORM_COUNT'] ?? 0),
        ], $rows);
    }

    public function exists(string $table): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table"
        );
        $stmt->execute(['table' => $table]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Benennt eine Tabelle um und führt alle bekannten easyDidak-Metadaten nach.
     *
     * MySQL/MariaDB führen RENAME TABLE implizit außerhalb normaler DML-
     * Transaktionen aus. Deshalb wird bei einem Metadatenfehler eine
     * kompensierende Rückbenennung versucht.
     */
    public function rename(string $oldName, string $newName): array
    {
        $oldName = $this->identifier($oldName, 'Bisheriger Tabellenname');
        $newName = $this->identifier($newName, 'Neuer Tabellenname');

        if ($oldName === $newName) {
            throw new RuntimeException('Der neue Tabellenname entspricht dem bisherigen Namen.');
        }
        if (!$this->exists($oldName)) {
            throw new RuntimeException('Die umzubenennende Tabelle existiert nicht.');
        }
        if ($this->exists($newName)) {
            throw new RuntimeException('Eine Tabelle mit dem neuen Namen existiert bereits.');
        }
        if (str_starts_with($oldName, 'dataform_')) {
            throw new RuntimeException('Interne DataForm-Systemtabellen dürfen nicht umbenannt werden.');
        }

        $updates = [
            ['table' => 'dataform_forms', 'column' => 'table_name'],
            ['table' => 'dataform_relations', 'column' => 'source_table'],
            ['table' => 'dataform_relations', 'column' => 'target_table'],
            ['table' => 'dataform_relations', 'column' => 'junction_table'],
            ['table' => 'dataform_fields', 'column' => 'relation_table'],
            ['table' => 'dataform_fields', 'column' => 'junction_table'],
        ];

        $counts = [];
        $renamed = false;

        try {
            $this->pdo->exec(
                'RENAME TABLE ' . $this->quote($oldName) . ' TO ' . $this->quote($newName)
            );
            $renamed = true;

            $this->pdo->beginTransaction();
            foreach ($updates as $update) {
                if (!$this->metadataColumnExists($update['table'], $update['column'])) {
                    continue;
                }
                $stmt = $this->pdo->prepare(
                    'UPDATE ' . $this->quote($update['table'])
                    . ' SET ' . $this->quote($update['column']) . ' = :new_name'
                    . ' WHERE ' . $this->quote($update['column']) . ' = :old_name'
                );
                $stmt->execute([
                    'new_name' => $newName,
                    'old_name' => $oldName,
                ]);
                $counts[$update['table'] . '.' . $update['column']] = $stmt->rowCount();
            }
            $this->pdo->commit();

            return [
                'old_name' => $oldName,
                'new_name' => $newName,
                'updated_references' => array_sum($counts),
                'details' => $counts,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($renamed && $this->exists($newName) && !$this->exists($oldName)) {
                try {
                    $this->pdo->exec(
                        'RENAME TABLE ' . $this->quote($newName) . ' TO ' . $this->quote($oldName)
                    );
                } catch (Throwable $rollbackError) {
                    throw new RuntimeException(
                        'Die Tabelle wurde umbenannt, aber die Metadaten konnten nicht aktualisiert '
                        . 'und die Rückbenennung konnte nicht durchgeführt werden. Ursache: '
                        . $e->getMessage() . ' Rückbenennung: ' . $rollbackError->getMessage(),
                        0,
                        $e
                    );
                }
            }

            throw new RuntimeException(
                'Die Tabelle konnte nicht vollständig umbenannt werden: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /**
     * Kontrolliertes Löschen einer Tabelle.
     * Standardmäßig wird bei vorhandenen Formularen oder Relationsverweisen blockiert.
     */
    public function drop(string $table, bool $removeMetadata = false): array
    {
        $table = $this->identifier($table, 'Tabellenname');

        if (!$this->exists($table)) {
            throw new RuntimeException('Die Tabelle existiert nicht.');
        }
        if (str_starts_with($table, 'dataform_')) {
            throw new RuntimeException('Interne DataForm-Systemtabellen dürfen nicht gelöscht werden.');
        }

        $usage = $this->usage($table);
        $referenceCount = array_sum($usage);

        if ($referenceCount > 0 && !$removeMetadata) {
            throw new RuntimeException(
                'Die Tabelle wird noch von DataForms oder Beziehungen verwendet. '
                . 'Aktivieren Sie die ausdrückliche Metadatenbereinigung oder benennen Sie die Tabelle nur um.'
            );
        }

        $deleted = [];
        if ($removeMetadata) {
            $this->pdo->beginTransaction();
            try {
                if ($this->metadataColumnExists('dataform_forms', 'table_name')) {
                    $ids = $this->pdo->prepare(
                        "SELECT id FROM dataform_forms WHERE table_name = :table"
                    );
                    $ids->execute(['table' => $table]);
                    $formIds = array_map('intval', $ids->fetchAll(PDO::FETCH_COLUMN));

                    if ($formIds) {
                        $placeholders = implode(',', array_fill(0, count($formIds), '?'));
                        $stmt = $this->pdo->prepare(
                            "DELETE FROM dataform_fields WHERE form_id IN ($placeholders)"
                        );
                        $stmt->execute($formIds);
                        $deleted['dataform_fields'] = $stmt->rowCount();
                    }

                    $stmt = $this->pdo->prepare(
                        "DELETE FROM dataform_forms WHERE table_name = :table"
                    );
                    $stmt->execute(['table' => $table]);
                    $deleted['dataform_forms'] = $stmt->rowCount();
                }

                if ($this->metadataColumnExists('dataform_relations', 'source_table')) {
                    $stmt = $this->pdo->prepare(
                        "DELETE FROM dataform_relations
                         WHERE source_table = :table OR target_table = :table OR junction_table = :table"
                    );
                    $stmt->execute(['table' => $table]);
                    $deleted['dataform_relations'] = $stmt->rowCount();
                }

                if ($this->metadataColumnExists('dataform_fields', 'relation_table')) {
                    $stmt = $this->pdo->prepare(
                        "UPDATE dataform_fields
                         SET relation_table = NULL,
                             relation_value_column = NULL,
                             relation_label_column = NULL,
                             junction_table = NULL,
                             junction_local_column = NULL,
                             junction_target_column = NULL
                         WHERE relation_table = :table OR junction_table = :table"
                    );
                    $stmt->execute(['table' => $table]);
                    $deleted['cleared_field_relations'] = $stmt->rowCount();
                }

                $this->pdo->commit();
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                throw $e;
            }
        }

        $this->pdo->exec('DROP TABLE ' . $this->quote($table));

        return [
            'table' => $table,
            'metadata_entries' => $referenceCount,
            'deleted_metadata' => $deleted,
        ];
    }

    /** @return array<string,int> */
    public function usage(string $table): array
    {
        $table = $this->identifier($table, 'Tabellenname');
        $checks = [
            'forms' => ['dataform_forms', 'table_name'],
            'relation_sources' => ['dataform_relations', 'source_table'],
            'relation_targets' => ['dataform_relations', 'target_table'],
            'junction_relations' => ['dataform_relations', 'junction_table'],
            'field_relations' => ['dataform_fields', 'relation_table'],
            'field_junctions' => ['dataform_fields', 'junction_table'],
        ];

        $result = [];
        foreach ($checks as $key => [$metaTable, $column]) {
            if (!$this->metadataColumnExists($metaTable, $column)) {
                $result[$key] = 0;
                continue;
            }
            $stmt = $this->pdo->prepare(
                'SELECT COUNT(*) FROM ' . $this->quote($metaTable)
                . ' WHERE ' . $this->quote($column) . ' = :table'
            );
            $stmt->execute(['table' => $table]);
            $result[$key] = (int)$stmt->fetchColumn();
        }
        return $result;
    }

    private function metadataColumnExists(string $table, string $column): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = :table
               AND COLUMN_NAME = :column"
        );
        $stmt->execute(['table' => $table, 'column' => $column]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function identifier(string $value, string $label): string
    {
        $value = trim($value);
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $value)) {
            throw new RuntimeException($label . ' enthält einen ungültigen SQL-Bezeichner.');
        }
        return $value;
    }

    private function quote(string $identifier): string
    {
        return '`' . $this->identifier($identifier, 'SQL-Bezeichner') . '`';
    }
}
