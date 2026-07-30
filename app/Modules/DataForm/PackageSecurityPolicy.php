<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use RuntimeException;

/**
 * Harte Vertrauensgrenze für zentral importierte DataForm-Pakete.
 * Die Prüfung arbeitet ohne Datenbankzugriff und ist deshalb separat testbar.
 */
final class PackageSecurityPolicy
{
    public const DEFAULT_MAX_UPLOAD_BYTES = 10_485_760;      // 10 MiB
    public const DEFAULT_MAX_DECODED_BYTES = 20_971_520;     // 20 MiB
    public const DEFAULT_MAX_JSON_BYTES = 10_485_760;        // 10 MiB
    public const DEFAULT_MAX_SQL_BYTES = 1_048_576;          // gesamt 1 MiB
    public const DEFAULT_MAX_SQL_STATEMENT_BYTES = 262_144;  // 256 KiB
    public const DEFAULT_MAX_SEED_ROWS = 5_000;
    public const DEFAULT_MAX_TABLES = 50;
    public const DEFAULT_MAX_FIELDS = 250;
    public const DEFAULT_MAX_RELATIONS = 250;
    public const DEFAULT_MAX_NESTING_DEPTH = 32;
    public const DEFAULT_MAX_STRING_BYTES = 1_048_576;

    /** @return list<string> */
    public static function allowedExtensions(): array
    {
        return ['php', 'edpkg'];
    }

    /** @return list<string> */
    public static function allowedMimeTypes(): array
    {
        return [
            'application/octet-stream',
            'application/x-httpd-php',
            'application/x-php',
            'text/plain',
            'text/x-php',
        ];
    }

    public static function validateUploadMetadata(array $file, int $maxBytes): void
    {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException(self::uploadErrorMessage($error));
        }

        $name = trim((string)($file['name'] ?? ''));
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($name === '' || !in_array($extension, self::allowedExtensions(), true)) {
            throw new RuntimeException('Zulässig sind ausschließlich DataForm-Pakete mit der Endung .php oder .edpkg.');
        }

        $size = (int)($file['size'] ?? 0);
        if ($size < 1 || $size > $maxBytes) {
            throw new RuntimeException('Die Paketdatei überschreitet das erlaubte Uploadlimit von ' . self::formatBytes($maxBytes) . '.');
        }
    }

    public static function validateDetectedMime(string $path): void
    {
        if (!function_exists('finfo_open')) {
            return;
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return;
        }
        $mime = (string)finfo_file($finfo, $path);
        finfo_close($finfo);
        if ($mime !== '' && !in_array(strtolower($mime), self::allowedMimeTypes(), true)) {
            throw new RuntimeException('Der erkannte Dateityp ist für DataForm-Pakete nicht zugelassen: ' . $mime);
        }
    }

    public static function validateInstallerContainer(string $content): void
    {
        if (!str_starts_with(ltrim($content), '<?php')) {
            throw new RuntimeException('Das Paket besitzt keinen gültigen PHP-Paketkopf.');
        }
        if (str_contains($content, "\0")) {
            throw new RuntimeException('Das Paket enthält unzulässige Nullbytes.');
        }
        if (preg_match('/<\?(?!php)/i', $content) === 1) {
            throw new RuntimeException('Alternative PHP-Kurz-Tags sind in Paketen nicht zulässig.');
        }
    }

    /** @param array<string,mixed> $envelope */
    public static function verifyEnvelopeChecksums(array $envelope): void
    {
        $manifest = $envelope['manifest'] ?? null;
        $payload = $envelope['payload'] ?? null;
        $integrity = $envelope['integrity'] ?? null;
        if (!is_array($manifest) || !is_array($payload) || !is_array($integrity)) {
            throw new RuntimeException('Integritätsprüfung kann wegen unvollständiger Paketdaten nicht ausgeführt werden.');
        }
        $payloadHash = (string)($integrity['payload_sha256'] ?? '');
        $manifestHash = (string)($integrity['manifest_sha256'] ?? '');
        if (!hash_equals($payloadHash, PackageManifest::checksum($payload))
            || !hash_equals($manifestHash, PackageManifest::checksum($manifest))) {
            throw new RuntimeException('SHA-256-Integritätsprüfung fehlgeschlagen.');
        }
    }

    /** @param array<string,mixed> $envelope */
    public static function validateEnvelopeStructure(array $envelope): void
    {
        $allowedEnvelopeKeys = ['manifest', 'payload', 'integrity'];
        self::rejectUnknownKeys($envelope, $allowedEnvelopeKeys, 'Paketumschlag');

        $manifest = $envelope['manifest'] ?? null;
        $payload = $envelope['payload'] ?? null;
        $integrity = $envelope['integrity'] ?? null;
        if (!is_array($manifest) || !is_array($payload) || !is_array($integrity)) {
            throw new RuntimeException('Paketumschlag, Manifest oder Nutzlast ist unvollständig.');
        }

        self::assertDepthAndStrings($envelope);
        self::validateManifest($manifest);
        self::validatePayload($payload);
        self::validateIntegrity($integrity);
    }

    /** @param array<string,mixed> $manifest */
    private static function validateManifest(array $manifest): void
    {
        foreach (['schema', 'schema_version', 'package_id', 'package_type', 'package_version'] as $key) {
            if (!isset($manifest[$key]) || !is_string($manifest[$key]) || trim($manifest[$key]) === '') {
                throw new RuntimeException("Manifestfeld {$key} fehlt oder ist ungültig.");
            }
        }
        if ($manifest['schema'] !== 'easyDidak.package-manifest' || $manifest['schema_version'] !== '2.0') {
            throw new RuntimeException('Manifestversion nicht unterstützt.');
        }
        if ($manifest['package_type'] !== 'import') {
            throw new RuntimeException('Nur zentrale easyDidak-Importpakete sind zulässig.');
        }
        if (preg_match('/^[a-f0-9]{32}$/', strtolower($manifest['package_id'])) !== 1) {
            throw new RuntimeException('Die Paket-ID muss aus 32 hexadezimalen Zeichen bestehen.');
        }
        if (strlen($manifest['package_version']) > 30) {
            throw new RuntimeException('Die Paketversion ist zu lang.');
        }
    }

    /** @param array<string,mixed> $integrity */
    private static function validateIntegrity(array $integrity): void
    {
        self::rejectUnknownKeys($integrity, ['algorithm', 'canonicalization', 'payload_sha256', 'manifest_sha256'], 'Integritätsblock');
        foreach (['payload_sha256', 'manifest_sha256'] as $key) {
            if (!isset($integrity[$key]) || !is_string($integrity[$key]) || preg_match('/^[a-f0-9]{64}$/', strtolower($integrity[$key])) !== 1) {
                throw new RuntimeException("Integritätswert {$key} ist ungültig.");
            }
        }
    }

    /** @param array<string,mixed> $payload */
    private static function validatePayload(array $payload): void
    {
        foreach (['form', 'fields', 'table'] as $key) {
            if (!array_key_exists($key, $payload)) {
                throw new RuntimeException("Pflichtbereich {$key} fehlt in der Paketnutzlast.");
            }
        }
        if (!is_array($payload['form']) || !is_array($payload['fields']) || !is_array($payload['table'])) {
            throw new RuntimeException('Formular-, Feld- oder Tabellenbereich ist ungültig.');
        }
        if (count($payload['fields']) > self::DEFAULT_MAX_FIELDS) {
            throw new RuntimeException('Das Paket enthält zu viele DataForm-Felder.');
        }
        $relations = $payload['relations'] ?? [];
        if (!is_array($relations) || count($relations) > self::DEFAULT_MAX_RELATIONS) {
            throw new RuntimeException('Das Paket enthält zu viele oder ungültige Relationen.');
        }

        $form = $payload['form'];
        foreach (['name', 'table_name'] as $key) {
            if (!isset($form[$key]) || !is_string($form[$key]) || trim($form[$key]) === '') {
                throw new RuntimeException("Formularfeld {$key} fehlt.");
            }
        }
        self::identifier((string)$form['table_name']);

        self::validateTableDefinition($payload['table']);
        if ((string)$payload['table']['name'] !== (string)$form['table_name']) {
            throw new RuntimeException('Haupttabelle und DataForm-Tabellenbezug stimmen nicht überein.');
        }

        $dependencies = $payload['dependencies']['tables'] ?? [];
        if (!is_array($dependencies) || count($dependencies) > self::DEFAULT_MAX_TABLES) {
            throw new RuntimeException('Das Paket enthält zu viele oder ungültige Abhängigkeitstabellen.');
        }

        $sqlBytes = strlen((string)($payload['table']['create_sql'] ?? ''));
        $rowCount = self::countRows($payload['seed_data'] ?? []);
        foreach ($dependencies as $dependency) {
            if (!is_array($dependency)) {
                throw new RuntimeException('Eine Abhängigkeitstabelle ist ungültig.');
            }
            self::validateTableDefinition($dependency);
            $sqlBytes += strlen((string)($dependency['create_sql'] ?? ''));
            $rowCount += self::countRows($dependency['data'] ?? []);
        }
        if ($sqlBytes > self::DEFAULT_MAX_SQL_BYTES) {
            throw new RuntimeException('Die gesamte SQL-Nutzlast überschreitet das Sicherheitslimit.');
        }
        if ($rowCount > self::DEFAULT_MAX_SEED_ROWS) {
            throw new RuntimeException('Das Paket enthält mehr als ' . self::DEFAULT_MAX_SEED_ROWS . ' Seed-Datensätze.');
        }

        foreach ($payload['fields'] as $field) {
            if (!is_array($field)) {
                throw new RuntimeException('Ein DataForm-Feld ist ungültig.');
            }
            if (isset($field['column_name'])) {
                self::identifier((string)$field['column_name']);
            }
            if (isset($field['field_name'])) {
                self::identifier((string)$field['field_name']);
            }
        }
        foreach ($relations as $relation) {
            if (!is_array($relation)) {
                throw new RuntimeException('Eine Relation ist ungültig.');
            }
            foreach (['source_table', 'source_field', 'target_table'] as $key) {
                if (isset($relation[$key])) {
                    self::identifier((string)$relation[$key]);
                }
            }
            if (isset($relation['target_field'])) {
                self::identifier((string)$relation['target_field']);
            }
        }
    }

    /** @param array<string,mixed> $table */
    private static function validateTableDefinition(array $table): void
    {
        $name = self::identifier((string)($table['name'] ?? ''));
        $sql = trim((string)($table['create_sql'] ?? ''));
        if ($sql === '') {
            return;
        }
        if (strlen($sql) > self::DEFAULT_MAX_SQL_STATEMENT_BYTES) {
            throw new RuntimeException("CREATE-TABLE-Anweisung für {$name} ist zu groß.");
        }
        self::validateCreateTableSql($sql, $name);
    }

    public static function validateCreateTableSql(string $sql, string $expectedTable): void
    {
        $expectedTable = self::identifier($expectedTable);
        if (str_contains($sql, "\0")) {
            throw new RuntimeException('SQL enthält Nullbytes.');
        }
        if (preg_match('/(?:--|#|\/\*)/', $sql) === 1) {
            throw new RuntimeException('SQL-Kommentare sind in Paket-DDL nicht zulässig.');
        }
        $withoutTrailing = rtrim($sql, " \t\r\n;");
        if (str_contains($withoutTrailing, ';')) {
            throw new RuntimeException('Pro Tabellendefinition ist genau eine SQL-Anweisung zulässig.');
        }
        if (preg_match('/\b(?:DROP|ALTER|TRUNCATE|RENAME|GRANT|REVOKE|LOAD|OUTFILE|DUMPFILE|PROCEDURE|FUNCTION|TRIGGER|EVENT|CALL|HANDLER|LOCK|UNLOCK|USE)\b/i', $withoutTrailing) === 1) {
            throw new RuntimeException('Die Paket-DDL enthält eine nicht zugelassene SQL-Operation.');
        }
        if (preg_match('/^\s*CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([A-Za-z_][A-Za-z0-9_]{0,63})`?\s*\(/i', $withoutTrailing, $match) !== 1) {
            throw new RuntimeException('Nur eine vollständige CREATE-TABLE-Anweisung ist zulässig.');
        }
        if (strcasecmp($match[1], $expectedTable) !== 0) {
            throw new RuntimeException('CREATE-TABLE-Ziel stimmt nicht mit dem Manifest überein.');
        }
        if (preg_match('/\bENGINE\s*=\s*(InnoDB|MyISAM)\b/i', $withoutTrailing) !== 1) {
            throw new RuntimeException('Die Tabellendefinition muss eine zugelassene Storage Engine festlegen.');
        }
    }

    private static function identifier(string $value): string
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $value) !== 1) {
            throw new RuntimeException('Ungültiger SQL-Bezeichner im Paket: ' . $value);
        }
        return $value;
    }

    private static function countRows(mixed $rows): int
    {
        if ($rows === null) {
            return 0;
        }
        if (!is_array($rows)) {
            throw new RuntimeException('Seed-Daten müssen als Liste vorliegen.');
        }
        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new RuntimeException('Jeder Seed-Datensatz muss ein Objekt sein.');
            }
        }
        return count($rows);
    }

    private static function assertDepthAndStrings(mixed $value, int $depth = 0): void
    {
        if ($depth > self::DEFAULT_MAX_NESTING_DEPTH) {
            throw new RuntimeException('Die Paketstruktur ist unzulässig tief verschachtelt.');
        }
        if (is_string($value)) {
            if (strlen($value) > self::DEFAULT_MAX_STRING_BYTES) {
                throw new RuntimeException('Ein einzelner Paketwert überschreitet das Größenlimit.');
            }
            if (str_contains($value, "\0")) {
                throw new RuntimeException('Ein Paketwert enthält Nullbytes.');
            }
            return;
        }
        if (is_array($value)) {
            foreach ($value as $item) {
                self::assertDepthAndStrings($item, $depth + 1);
            }
        }
    }

    /** @param array<string,mixed> $array @param list<string> $allowed */
    private static function rejectUnknownKeys(array $array, array $allowed, string $scope): void
    {
        $unknown = array_diff(array_keys($array), $allowed);
        if ($unknown !== []) {
            throw new RuntimeException($scope . ' enthält unbekannte Schlüssel: ' . implode(', ', array_map('strval', $unknown)));
        }
    }

    private static function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Die Paketdatei überschreitet das serverseitige Uploadlimit.',
            UPLOAD_ERR_PARTIAL => 'Die Paketdatei wurde nur teilweise übertragen.',
            UPLOAD_ERR_NO_FILE => 'Es wurde keine Paketdatei übertragen.',
            UPLOAD_ERR_NO_TMP_DIR => 'Das temporäre Uploadverzeichnis fehlt.',
            UPLOAD_ERR_CANT_WRITE => 'Die Paketdatei konnte nicht temporär gespeichert werden.',
            UPLOAD_ERR_EXTENSION => 'Eine PHP-Erweiterung hat den Upload gestoppt.',
            default => 'Der Paket-Upload ist fehlgeschlagen.',
        };
    }

    private static function formatBytes(int $bytes): string
    {
        return number_format($bytes / 1_048_576, 1, ',', '.') . ' MiB';
    }
}
