<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use JsonException;
use RuntimeException;

final class PackageManifest
{
    public const FORMAT_VERSION = '2.0';
    public const GENERATOR_VERSION = '5.0.0-RC.5.build.0122';

    /** @return array<string,mixed> */
    public static function finalize(array $payload, string $packageType): array
    {
        $packageId = self::packageId($payload, $packageType);

        $manifest = [
            'manifest' => [
                'schema' => 'easyDidak.package-manifest',
                'schema_version' => self::FORMAT_VERSION,
                'package_id' => $packageId,
                'package_type' => $packageType,
                'package_version' => '1.0.0',
                'generator' => [
                    'name' => 'easyDidak',
                    'version' => self::GENERATOR_VERSION,
                ],
                'created_at' => gmdate('c'),
                'requirements' => [
                    'php' => [
                        'min' => '8.2.0',
                        'extensions' => ['pdo', 'pdo_mysql', 'json', 'zlib'],
                    ],
                    'database' => [
                        'mariadb_min' => '10.4.0',
                        'mysql_min' => '8.0.0',
                    ],
                    'easyDidak' => $packageType === 'import'
                        ? ['min' => 'RC.4.17.0', 'max_exclusive' => 'RC.5.0.0']
                        : null,
                ],
                'capabilities' => self::capabilities($payload, $packageType),
                'contents' => self::contents($payload),
            ],
            'payload' => $payload,
        ];

        $manifest['integrity'] = [
            'algorithm' => 'sha256',
            'canonicalization' => 'recursive-key-sort-json-v1',
            'payload_sha256' => self::checksum($manifest['payload']),
            'manifest_sha256' => self::checksum($manifest['manifest']),
        ];

        return $manifest;
    }

    public static function checksum(array $value): string
    {
        return hash('sha256', self::canonicalJson($value));
    }

    public static function canonicalJson(array $value): string
    {
        $normalized = self::sortRecursive($value);
        try {
            return json_encode(
                $normalized,
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_PRESERVE_ZERO_FRACTION
                | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $e) {
            throw new RuntimeException('Manifest konnte nicht kanonisiert werden.', 0, $e);
        }
    }

    /** @return array<string,mixed> */
    private static function sortRecursive(array $value): array
    {
        if (array_is_list($value)) {
            return array_map(
                static fn(mixed $item): mixed =>
                    is_array($item) ? self::sortRecursive($item) : $item,
                $value
            );
        }

        ksort($value, SORT_STRING);
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = self::sortRecursive($item);
            }
        }
        return $value;
    }

    private static function packageId(array $payload, string $type): string
    {
        $name = (string)($payload['form']['name'] ?? $payload['slug'] ?? 'dataform');
        $table = (string)($payload['table']['name'] ?? 'unknown');
        return substr(hash('sha256', $type . '|' . $name . '|' . $table), 0, 32);
    }

    /** @return array<string,mixed> */
    private static function capabilities(array $payload, string $type): array
    {
        $fields = $payload['fields'] ?? [];
        return [
            'standalone_runtime' => $type === 'standalone',
            'recursive_dependencies' => isset($payload['dependencies']),
            'seed_data' => !empty($payload['seed_data']),
            'dependency_data' => !empty($payload['options']['include_dependency_data']),
            'relations' => !empty($payload['relations']),
            'many_to_many_metadata' => count(array_filter(
                is_array($fields) ? $fields : [],
                static fn(array $field): bool =>
                    !empty($field['junction_table'])
                    || (($field['widget_type'] ?? '') === 'many_to_many')
            )) > 0,
            'dependent_select_metadata' => count(array_filter(
                is_array($fields) ? $fields : [],
                static fn(array $field): bool =>
                    !empty($field['dependency_parent_field'])
                    || !empty($field['dependency_filter_column'])
            )) > 0,
        ];
    }

    /** @return array<string,int> */
    private static function contents(array $payload): array
    {
        return [
            'forms' => 1 + count($payload['dependencies']['forms'] ?? []),
            'fields' => count($payload['fields'] ?? []),
            'relations' => count($payload['dependencies']['relations'] ?? $payload['relations'] ?? []),
            'tables' => count($payload['dependencies']['tables'] ?? [])
                ?: (isset($payload['table']) ? 1 : 0),
            'cycles' => count($payload['dependencies']['cycles'] ?? []),
            'seed_rows' => count($payload['seed_data'] ?? []),
        ];
    }
}
