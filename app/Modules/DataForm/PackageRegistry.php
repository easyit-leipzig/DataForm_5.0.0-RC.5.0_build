<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use PDO;
use RuntimeException;

final class PackageRegistry
{
    public function __construct(private PDO $pdo)
    {
        $this->ensureTable();
    }

    public function ensureTable(): void
    {
        $this->pdo->exec(
            "CREATE TABLE IF NOT EXISTS `dataform_package_exports` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `package_id` CHAR(32) NOT NULL,
                `package_type` VARCHAR(20) NOT NULL,
                `package_version` VARCHAR(30) NOT NULL,
                `manifest_schema_version` VARCHAR(20) NOT NULL,
                `generator_version` VARCHAR(40) NOT NULL,
                `form_id` BIGINT UNSIGNED NOT NULL,
                `form_name` VARCHAR(150) NOT NULL,
                `table_name` VARCHAR(64) NOT NULL,
                `filename` VARCHAR(255) NOT NULL,
                `file_size_bytes` BIGINT UNSIGNED NOT NULL,
                `file_sha256` CHAR(64) NOT NULL,
                `payload_sha256` CHAR(64) NOT NULL,
                `manifest_sha256` CHAR(64) NOT NULL,
                `content_forms` INT UNSIGNED NOT NULL DEFAULT 0,
                `content_fields` INT UNSIGNED NOT NULL DEFAULT 0,
                `content_relations` INT UNSIGNED NOT NULL DEFAULT 0,
                `content_tables` INT UNSIGNED NOT NULL DEFAULT 0,
                `content_cycles` INT UNSIGNED NOT NULL DEFAULT 0,
                `content_seed_rows` INT UNSIGNED NOT NULL DEFAULT 0,
                `export_options_json` LONGTEXT NULL,
                `exported_by` VARCHAR(190) NULL,
                `exported_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_package_exports_package_id` (`package_id`),
                KEY `idx_package_exports_form_id` (`form_id`),
                KEY `idx_package_exports_file_sha256` (`file_sha256`),
                KEY `idx_package_exports_exported_at` (`exported_at`)
            ) ENGINE=InnoDB
              DEFAULT CHARSET=utf8mb4
              COLLATE=utf8mb4_unicode_ci"
        );
    }

    /**
     * @param array<string,mixed> $package
     * @param array<string,mixed> $options
     */
    public function register(
        int $formId,
        string $packageType,
        array $package,
        array $options = [],
        ?string $exportedBy = null
    ): int {
        $manifestEnvelope = $package['manifest'] ?? null;
        if (!is_array($manifestEnvelope)
            || !is_array($manifestEnvelope['manifest'] ?? null)
            || !is_array($manifestEnvelope['payload'] ?? null)
            || !is_array($manifestEnvelope['integrity'] ?? null)
        ) {
            throw new RuntimeException('Der Paketexport enthält keinen registrierbaren Manifestumschlag.');
        }

        $meta = $manifestEnvelope['manifest'];
        $payload = $manifestEnvelope['payload'];
        $integrity = $manifestEnvelope['integrity'];
        $contents = $meta['contents'] ?? [];
        $content = (string)($package['content'] ?? '');
        $filename = (string)($package['filename'] ?? '');

        if ($content === '' || $filename === '') {
            throw new RuntimeException('Paketdatei oder Dateiname fehlt.');
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO dataform_package_exports (
                package_id, package_type, package_version,
                manifest_schema_version, generator_version,
                form_id, form_name, table_name, filename,
                file_size_bytes, file_sha256, payload_sha256, manifest_sha256,
                content_forms, content_fields, content_relations,
                content_tables, content_cycles, content_seed_rows,
                export_options_json, exported_by
            ) VALUES (
                :package_id, :package_type, :package_version,
                :manifest_schema_version, :generator_version,
                :form_id, :form_name, :table_name, :filename,
                :file_size_bytes, :file_sha256, :payload_sha256, :manifest_sha256,
                :content_forms, :content_fields, :content_relations,
                :content_tables, :content_cycles, :content_seed_rows,
                :export_options_json, :exported_by
            )"
        );

        $stmt->execute([
            'package_id' => (string)$meta['package_id'],
            'package_type' => $packageType,
            'package_version' => (string)($meta['package_version'] ?? ''),
            'manifest_schema_version' => (string)($meta['schema_version'] ?? ''),
            'generator_version' => (string)($meta['generator']['version'] ?? ''),
            'form_id' => $formId,
            'form_name' => (string)($payload['form']['name'] ?? ''),
            'table_name' => (string)($payload['table']['name'] ?? ''),
            'filename' => $filename,
            'file_size_bytes' => strlen($content),
            'file_sha256' => hash('sha256', $content),
            'payload_sha256' => (string)$integrity['payload_sha256'],
            'manifest_sha256' => (string)$integrity['manifest_sha256'],
            'content_forms' => (int)($contents['forms'] ?? 0),
            'content_fields' => (int)($contents['fields'] ?? 0),
            'content_relations' => (int)($contents['relations'] ?? 0),
            'content_tables' => (int)($contents['tables'] ?? 0),
            'content_cycles' => (int)($contents['cycles'] ?? 0),
            'content_seed_rows' => (int)($contents['seed_rows'] ?? 0),
            'export_options_json' => json_encode(
                $options,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            ),
            'exported_by' => $exportedBy,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /** @return list<array<string,mixed>> */
    public function latest(int $limit = 50): array
    {
        $limit = max(1, min(500, $limit));
        return $this->pdo->query(
            "SELECT *
             FROM dataform_package_exports
             ORDER BY id DESC
             LIMIT {$limit}"
        )->fetchAll();
    }

    /** @return array<string,mixed> */
    public function find(int $id): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM dataform_package_exports WHERE id = ?"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            throw new RuntimeException('Der Exportnachweis wurde nicht gefunden.');
        }
        return $row;
    }

    /** @return array<string,mixed> */
    public function verifyFile(int $id, string $content): array
    {
        $record = $this->find($id);
        $actual = hash('sha256', $content);
        return [
            'valid' => hash_equals((string)$record['file_sha256'], $actual),
            'expected_sha256' => (string)$record['file_sha256'],
            'actual_sha256' => $actual,
            'record' => $record,
        ];
    }

    public function receiptText(int $id): string
    {
        $row = $this->find($id);
        $options = json_decode((string)($row['export_options_json'] ?? '{}'), true);
        if (!is_array($options)) {
            $options = [];
        }

        $lines = [
            'easyDidak Paket-Exportnachweis',
            '================================',
            '',
            'Register-ID: ' . $row['id'],
            'Paket-ID: ' . $row['package_id'],
            'Pakettyp: ' . $row['package_type'],
            'Paketversion: ' . $row['package_version'],
            'Manifestversion: ' . $row['manifest_schema_version'],
            'Generator: ' . $row['generator_version'],
            'DataForm-ID: ' . $row['form_id'],
            'DataForm: ' . $row['form_name'],
            'Tabelle: ' . $row['table_name'],
            'Dateiname: ' . $row['filename'],
            'Dateigröße: ' . $row['file_size_bytes'] . ' Byte',
            'Exportzeitpunkt: ' . $row['exported_at'],
            'Exportiert durch: ' . ($row['exported_by'] ?: 'nicht erfasst'),
            '',
            'SHA-256 der vollständigen Paketdatei:',
            $row['file_sha256'],
            '',
            'SHA-256 der Manifest-Nutzlast:',
            $row['payload_sha256'],
            '',
            'SHA-256 des Manifests:',
            $row['manifest_sha256'],
            '',
            'Paketinhalt:',
            '  DataForms: ' . $row['content_forms'],
            '  Felder: ' . $row['content_fields'],
            '  Relationen: ' . $row['content_relations'],
            '  Tabellen: ' . $row['content_tables'],
            '  Zyklen: ' . $row['content_cycles'],
            '  Startdatensätze: ' . $row['content_seed_rows'],
            '',
            'Exportoptionen:',
            json_encode(
                $options,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ) ?: '{}',
            '',
            'Prüfung unter Windows:',
            'certutil -hashfile "' . $row['filename'] . '" SHA256',
            '',
            'Prüfung unter Linux/macOS:',
            'sha256sum "' . $row['filename'] . '"',
            '',
        ];

        return implode(PHP_EOL, $lines);
    }
}
