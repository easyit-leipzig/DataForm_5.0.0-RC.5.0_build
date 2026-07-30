<?php
declare(strict_types=1);

namespace EasyDidak\Modules\Migration;

use PDO;
use RuntimeException;
use Throwable;

final class MigrationManager
{
    public function __construct(
        private PDO $pdo,
        private string $migrationPath
    ) {
        $this->ensureHistoryTable();
    }

    public function ensureHistoryTable(): void
    {
        $this->pdo->exec(
            "CREATE TABLE IF NOT EXISTS `dataform_migrations` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `migration_key` VARCHAR(190) NOT NULL,
                `migration_name` VARCHAR(255) NOT NULL,
                `checksum` CHAR(64) NOT NULL,
                `batch_no` INT UNSIGNED NOT NULL,
                `status` VARCHAR(20) NOT NULL,
                `execution_ms` INT UNSIGNED NOT NULL DEFAULT 0,
                `error_message` TEXT NULL,
                `executed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_dataform_migrations_key` (`migration_key`),
                KEY `idx_dataform_migrations_status` (`status`),
                KEY `idx_dataform_migrations_batch` (`batch_no`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    /** @return list<array<string,mixed>> */
    public function discover(): array
    {
        if (!is_dir($this->migrationPath)) {
            throw new RuntimeException('Das Migrationsverzeichnis wurde nicht gefunden.');
        }

        $files = glob(rtrim($this->migrationPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.migration.php') ?: [];
        sort($files, SORT_STRING);

        $history = $this->historyByKey();
        $result = [];

        foreach ($files as $file) {
            $definition = $this->loadDefinition($file);
            $key = (string)$definition['key'];
            $checksum = hash_file('sha256', $file);
            if ($checksum === false) {
                throw new RuntimeException('Die Prüfsumme konnte nicht berechnet werden.');
            }

            $applied = $history[$key] ?? null;
            $state = 'pending';
            if (is_array($applied)) {
                $state = hash_equals((string)$applied['checksum'], $checksum)
                    ? (string)$applied['status']
                    : 'changed';
            }

            $result[] = [
                'key' => $key,
                'name' => (string)$definition['name'],
                'description' => (string)($definition['description'] ?? ''),
                'file' => basename($file),
                'checksum' => $checksum,
                'state' => $state,
                'history' => $applied,
            ];
        }

        return $result;
    }

    /** @return array<string,mixed> */
    public function status(): array
    {
        $items = $this->discover();
        $counts = [
            'total' => count($items),
            'pending' => 0,
            'success' => 0,
            'failed' => 0,
            'changed' => 0,
        ];

        foreach ($items as $item) {
            $state = (string)$item['state'];
            if (isset($counts[$state])) {
                $counts[$state]++;
            }
        }

        return [
            'current_version' => $this->currentVersion(),
            'latest_available' => $items ? (string)end($items)['key'] : null,
            'counts' => $counts,
            'items' => $items,
        ];
    }

    /** @return list<array<string,mixed>> */
    public function migrate(?string $onlyKey = null): array
    {
        $items = $this->discover();
        $batch = $this->nextBatch();
        $results = [];

        foreach ($items as $item) {
            if ($onlyKey !== null && $item['key'] !== $onlyKey) {
                continue;
            }
            if ($item['state'] === 'success') {
                $results[] = [
                    'key' => $item['key'],
                    'status' => 'skipped',
                    'message' => 'Bereits erfolgreich ausgeführt.',
                ];
                continue;
            }
            if ($item['state'] === 'changed') {
                throw new RuntimeException(
                    'Die bereits registrierte Migration ' . $item['key']
                    . ' wurde nachträglich verändert. Automatische Ausführung abgebrochen.'
                );
            }

            $results[] = $this->execute((string)$item['file'], $batch);
        }

        if ($onlyKey !== null && $results === []) {
            throw new RuntimeException('Die angeforderte Migration wurde nicht gefunden.');
        }

        return $results;
    }

    /** @return list<array<string,mixed>> */
    public function history(): array
    {
        return $this->pdo->query(
            "SELECT * FROM dataform_migrations ORDER BY id DESC"
        )->fetchAll();
    }

    public function currentVersion(): ?string
    {
        $value = $this->pdo->query(
            "SELECT migration_key
             FROM dataform_migrations
             WHERE status = 'success'
             ORDER BY migration_key DESC
             LIMIT 1"
        )->fetchColumn();

        return $value !== false ? (string)$value : null;
    }

    /** @return array<string,mixed> */
    private function execute(string $fileName, int $batch): array
    {
        $file = rtrim($this->migrationPath, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . basename($fileName);
        $definition = $this->loadDefinition($file);
        $key = (string)$definition['key'];
        $name = (string)$definition['name'];
        $checksum = hash_file('sha256', $file);

        if ($checksum === false) {
            throw new RuntimeException('Die Prüfsumme der Migration konnte nicht gelesen werden.');
        }

        $started = microtime(true);

        try {
            $this->pdo->beginTransaction();
            ($definition['up'])($this->pdo, $this);
            $elapsed = (int)round((microtime(true) - $started) * 1000);

            $stmt = $this->pdo->prepare(
                "INSERT INTO dataform_migrations
                    (migration_key, migration_name, checksum, batch_no, status, execution_ms, error_message)
                 VALUES
                    (:migration_key, :migration_name, :checksum, :batch_no, 'success', :execution_ms, NULL)
                 ON DUPLICATE KEY UPDATE
                    migration_name = VALUES(migration_name),
                    checksum = VALUES(checksum),
                    batch_no = VALUES(batch_no),
                    status = 'success',
                    execution_ms = VALUES(execution_ms),
                    error_message = NULL,
                    executed_at = CURRENT_TIMESTAMP"
            );
            $stmt->execute([
                'migration_key' => $key,
                'migration_name' => $name,
                'checksum' => $checksum,
                'batch_no' => $batch,
                'execution_ms' => $elapsed,
            ]);

            if ($this->pdo->inTransaction()) {
                $this->pdo->commit();
            }

            return [
                'key' => $key,
                'status' => 'success',
                'message' => 'Migration erfolgreich ausgeführt.',
                'execution_ms' => $elapsed,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            $elapsed = (int)round((microtime(true) - $started) * 1000);
            $this->recordFailure($key, $name, $checksum, $batch, $elapsed, $e->getMessage());

            return [
                'key' => $key,
                'status' => 'failed',
                'message' => $e->getMessage(),
                'execution_ms' => $elapsed,
            ];
        }
    }

    private function recordFailure(
        string $key,
        string $name,
        string $checksum,
        int $batch,
        int $elapsed,
        string $message
    ): void {
        $stmt = $this->pdo->prepare(
            "INSERT INTO dataform_migrations
                (migration_key, migration_name, checksum, batch_no, status, execution_ms, error_message)
             VALUES
                (:migration_key, :migration_name, :checksum, :batch_no, 'failed', :execution_ms, :error_message)
             ON DUPLICATE KEY UPDATE
                migration_name = VALUES(migration_name),
                checksum = VALUES(checksum),
                batch_no = VALUES(batch_no),
                status = 'failed',
                execution_ms = VALUES(execution_ms),
                error_message = VALUES(error_message),
                executed_at = CURRENT_TIMESTAMP"
        );
        $stmt->execute([
            'migration_key' => $key,
            'migration_name' => $name,
            'checksum' => $checksum,
            'batch_no' => $batch,
            'execution_ms' => $elapsed,
            'error_message' => mb_substr($message, 0, 5000),
        ]);
    }

    /** @return array<string,array<string,mixed>> */
    private function historyByKey(): array
    {
        $rows = $this->history();
        $result = [];
        foreach ($rows as $row) {
            $result[(string)$row['migration_key']] = $row;
        }
        return $result;
    }

    private function nextBatch(): int
    {
        return (int)$this->pdo->query(
            "SELECT COALESCE(MAX(batch_no), 0) + 1 FROM dataform_migrations"
        )->fetchColumn();
    }

    /** @return array<string,mixed> */
    private function loadDefinition(string $file): array
    {
        if (!is_file($file)) {
            throw new RuntimeException('Migrationsdatei nicht gefunden: ' . basename($file));
        }

        $definition = require $file;
        if (!is_array($definition)) {
            throw new RuntimeException('Eine Migration muss eine Array-Definition zurückgeben.');
        }

        foreach (['key', 'name', 'up'] as $required) {
            if (!array_key_exists($required, $definition)) {
                throw new RuntimeException(
                    'Migration ' . basename($file) . ' enthält kein Feld "' . $required . '".'
                );
            }
        }

        if (!preg_match('/^[0-9]{8}_[0-9]{4}_[A-Za-z0-9_]+$/', (string)$definition['key'])) {
            throw new RuntimeException('Der Migrationsschlüssel ist ungültig.');
        }
        if (!is_callable($definition['up'])) {
            throw new RuntimeException('Die up-Methode der Migration ist nicht aufrufbar.');
        }

        return $definition;
    }

    public function tableExists(string $table): bool
    {
        $this->assertIdentifier($table);
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table"
        );
        $stmt->execute(['table' => $table]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function columnExists(string $table, string $column): bool
    {
        $this->assertIdentifier($table);
        $this->assertIdentifier($column);
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = :table
               AND COLUMN_NAME = :column"
        );
        $stmt->execute(['table' => $table, 'column' => $column]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function addColumnIfMissing(
        string $table,
        string $column,
        string $definition
    ): void {
        $this->assertIdentifier($table);
        $this->assertIdentifier($column);
        if ($this->columnExists($table, $column)) {
            return;
        }
        if (str_contains($definition, ';')) {
            throw new RuntimeException('Spaltendefinition darf kein Semikolon enthalten.');
        }
        $this->pdo->exec(
            "ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}"
        );
    }

    private function assertIdentifier(string $value): void
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $value)) {
            throw new RuntimeException('Ungültiger SQL-Bezeichner.');
        }
    }
}
