<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use PDO;
use RuntimeException;

final class PackageManager
{
    public function __construct(private PDO $pdo) {}

    /** @return list<array<string,mixed>> */
    public function exportableForms(): array
    {
        return $this->pdo->query(
            "SELECT f.*, COUNT(ff.id) AS field_count
             FROM dataform_forms f
             LEFT JOIN dataform_fields ff ON ff.form_id = f.id
             GROUP BY f.id
             ORDER BY f.name"
        )->fetchAll();
    }

    /**
     * Erstellt ein selbstinstallierendes Einzeldatei-Paket.
     *
     * @return array{filename:string,content:string,manifest:array<string,mixed>}
     */
    public function build(int $formId, array $options = []): array
    {
        $form = $this->form($formId);
        $fields = $this->fields($formId);
        $table = (string)$form['table_name'];

        $dependencies = (new PackageDependencyResolver($this->pdo))->resolve(
            $formId,
            (int)($options['dependency_depth'] ?? 5),
            !empty($options['include_dependency_data']),
            (int)($options['dependency_row_limit'] ?? 500)
        );

        $manifest = [
            'package_format' => 'easyDidak-dataform-package',
            'package_version' => '1.1',
            'generator_version' => 'RC.4.19.0',
            'generated_at' => gmdate('c'),
            'form' => $this->cleanRow($form, ['id', 'created_at', 'updated_at']),
            'fields' => array_map(
                fn(array $field): array => $this->cleanRow($field, ['id', 'form_id']),
                $fields
            ),
            'table' => [
                'name' => $table,
                'create_sql' => $this->createTableSql($table),
            ],
            'relations' => $this->relatedRelations($table, $fields),
            'dependencies' => $dependencies,
            'options' => [
                'install_table' => !empty($options['install_table']),
                'replace_existing_form' => !empty($options['replace_existing_form']),
                'include_dependency_data' => !empty($options['include_dependency_data']),
                'dependency_depth' => (int)($options['dependency_depth'] ?? 5),
                'dependency_row_limit' => (int)($options['dependency_row_limit'] ?? 500),
            ],
        ];

        if (!empty($options['include_seed_data'])) {
            $manifest['seed_data'] = $this->seedData($table, 500);
        }

        $manifest = PackageManifest::finalize($manifest, 'import');

        $slug = $this->slug((string)$form['name']);
        $filename = $slug . '.php';
        $content = $this->renderInstaller($manifest);

        return compact('filename', 'content', 'manifest');
    }

    /** @return array<string,mixed> */
    private function form(int $id): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM dataform_forms WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            throw new RuntimeException('Die DataForm wurde nicht gefunden.');
        }
        return $row;
    }

    /** @return list<array<string,mixed>> */
    private function fields(int $formId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM dataform_fields WHERE form_id = :form_id ORDER BY sort_order, id"
        );
        $stmt->execute(['form_id' => $formId]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string,mixed>> */
    private function relatedRelations(string $table, array $fields): array
    {
        if (!$this->tableExists('dataform_relations')) {
            return [];
        }

        $tables = [$table => true];
        foreach ($fields as $field) {
            foreach (['relation_table', 'junction_table'] as $key) {
                $name = trim((string)($field[$key] ?? ''));
                if ($name !== '') {
                    $tables[$name] = true;
                }
            }
        }

        $names = array_keys($tables);
        $placeholders = implode(',', array_fill(0, count($names), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT * FROM dataform_relations
             WHERE source_table IN ($placeholders)
                OR target_table IN ($placeholders)
                OR junction_table IN ($placeholders)
             ORDER BY id"
        );
        $stmt->execute(array_merge($names, $names, $names));

        return array_map(
            fn(array $row): array => $this->cleanRow($row, ['id', 'created_at', 'updated_at']),
            $stmt->fetchAll()
        );
    }

    private function createTableSql(string $table): string
    {
        $table = $this->identifier($table);
        $stmt = $this->pdo->query('SHOW CREATE TABLE `' . $table . '`');
        $row = $stmt->fetch();
        if (!is_array($row)) {
            throw new RuntimeException('Das CREATE-TABLE-Schema konnte nicht gelesen werden.');
        }
        $sql = (string)(array_values($row)[1] ?? '');
        if ($sql === '') {
            throw new RuntimeException('Das CREATE-TABLE-Schema ist leer.');
        }
        return $sql;
    }

    /** @return list<array<string,mixed>> */
    private function seedData(string $table, int $limit): array
    {
        $table = $this->identifier($table);
        $stmt = $this->pdo->query('SELECT * FROM `' . $table . '` LIMIT ' . max(1, min(500, $limit)));
        return $stmt->fetchAll();
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table"
        );
        $stmt->execute(['table' => $table]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /** @return array<string,mixed> */
    private function cleanRow(array $row, array $remove): array
    {
        foreach ($remove as $key) {
            unset($row[$key]);
        }
        return $row;
    }

    private function slug(string $name): string
    {
        $name = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: $name;
        $name = strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $name) ?? '');
        $name = trim($name, '_');
        return $name !== '' ? $name : 'dataform_package';
    }

    private function identifier(string $value): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $value)) {
            throw new RuntimeException('Ein Tabellenname ist kein gültiger SQL-Bezeichner.');
        }
        return $value;
    }

    private function renderInstaller(array $manifest): string
    {
        $payload = base64_encode(gzencode(
            json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            9
        ));

        $template = <<<'PHP'
<?php
declare(strict_types=1);

/**
 * easyDidak DataForm-Paket
 *
 * Einspielen:
 * 1. Datei in das Zielverzeichnis hochladen.
 * 2. Im Browser aufrufen.
 * 3. Datenbankzugang prüfen oder vorhandene easyDidak-Konfiguration verwenden.
 * 4. Installation bestätigen.
 * 5. Diese Datei anschließend löschen.
 */

const EASYDIDAK_PACKAGE_PAYLOAD = '__PAYLOAD__';

function packageManifest(): array
{
    $decoded = base64_decode(EASYDIDAK_PACKAGE_PAYLOAD, true);
    if ($decoded === false) {
        throw new RuntimeException('Das Paket ist beschädigt.');
    }
    $json = gzdecode($decoded);
    if ($json === false) {
        throw new RuntimeException('Das Paket kann nicht entpackt werden.');
    }
    $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($data)
        || ($data['manifest']['schema'] ?? '') !== 'easyDidak.package-manifest'
        || ($data['manifest']['schema_version'] ?? '') !== '2.0'
        || ($data['manifest']['package_type'] ?? '') !== 'import'
        || !is_array($data['payload'] ?? null)
        || !is_array($data['integrity'] ?? null)
    ) {
        throw new RuntimeException('Das Paketmanifest ist ungültig oder nicht kompatibel.');
    }

    $canonical = static function (mixed $value) use (&$canonical): mixed {
        if (!is_array($value)) {
            return $value;
        }
        if (array_is_list($value)) {
            return array_map($canonical, $value);
        }
        ksort($value, SORT_STRING);
        foreach ($value as $key => $item) {
            $value[$key] = $canonical($item);
        }
        return $value;
    };
    $encode = static function (array $value) use ($canonical): string {
        return json_encode(
            $canonical($value),
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_PRESERVE_ZERO_FRACTION
            | JSON_THROW_ON_ERROR
        );
    };

    $payloadHash = hash('sha256', $encode($data['payload']));
    $manifestHash = hash('sha256', $encode($data['manifest']));
    if (!hash_equals((string)($data['integrity']['payload_sha256'] ?? ''), $payloadHash)
        || !hash_equals((string)($data['integrity']['manifest_sha256'] ?? ''), $manifestHash)
    ) {
        throw new RuntimeException('Integritätsprüfung fehlgeschlagen. Das Paket wurde verändert oder beschädigt.');
    }

    $requirements = $data['manifest']['requirements'] ?? [];
    if (version_compare(PHP_VERSION, (string)($requirements['php']['min'] ?? '8.2.0'), '<')) {
        throw new RuntimeException('Die installierte PHP-Version ist zu alt.');
    }
    foreach (($requirements['php']['extensions'] ?? []) as $extension) {
        if (!extension_loaded((string)$extension)) {
            throw new RuntimeException('Erforderliche PHP-Erweiterung fehlt: ' . $extension);
        }
    }

    $payload = $data['payload'];
    if (($payload['package_format'] ?? '') !== 'easyDidak-dataform-package') {
        throw new RuntimeException('Das innere Paketformat ist ungültig.');
    }
    $payload['_package_manifest'] = $data['manifest'];
    $payload['_package_integrity'] = $data['integrity'];
    return $payload;
}

function packagePdo(): PDO
{
    $autoload = __DIR__ . '/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
        if (class_exists(\EasyDidak\Core\Config::class) && class_exists(\EasyDidak\Core\Database::class)) {
            \EasyDidak\Core\Config::load(__DIR__);
            return \EasyDidak\Core\Database::connection();
        }
    }

    $host = trim((string)($_POST['db_host'] ?? '127.0.0.1'));
    $port = (int)($_POST['db_port'] ?? 3306);
    $database = trim((string)($_POST['db_name'] ?? ''));
    $username = trim((string)($_POST['db_user'] ?? 'root'));
    $password = (string)($_POST['db_password'] ?? '');

    if ($database === '') {
        throw new RuntimeException('Es wurde keine Zieldatenbank angegeben.');
    }

    return new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

function ensureMetadata(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS dataform_forms (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(150) NOT NULL,
        table_name VARCHAR(64) NOT NULL,
        description TEXT NULL,
        form_title VARCHAR(200) NULL,
        submit_label VARCHAR(100) NOT NULL DEFAULT 'Speichern',
        success_message VARCHAR(500) NULL,
        records_per_page INT UNSIGNED NOT NULL DEFAULT 20,
        css_class VARCHAR(120) NULL,
        show_description TINYINT(1) NOT NULL DEFAULT 1,
        allow_create TINYINT(1) NOT NULL DEFAULT 1,
        allow_update TINYINT(1) NOT NULL DEFAULT 1,
        allow_delete TINYINT(1) NOT NULL DEFAULT 1,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_dataform_forms_name (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS dataform_fields (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        form_id BIGINT UNSIGNED NOT NULL,
        column_name VARCHAR(64) NOT NULL,
        label VARCHAR(150) NOT NULL,
        widget_type VARCHAR(40) NOT NULL DEFAULT 'text',
        placeholder VARCHAR(255) NULL,
        help_text VARCHAR(500) NULL,
        is_required TINYINT(1) NOT NULL DEFAULT 0,
        is_visible TINYINT(1) NOT NULL DEFAULT 1,
        is_readonly TINYINT(1) NOT NULL DEFAULT 0,
        sort_order INT NOT NULL DEFAULT 0,
        relation_table VARCHAR(64) NULL,
        relation_value_column VARCHAR(64) NULL,
        relation_label_column VARCHAR(64) NULL,
        empty_option_label VARCHAR(150) NULL,
        junction_table VARCHAR(64) NULL,
        junction_local_column VARCHAR(64) NULL,
        junction_target_column VARCHAR(64) NULL,
        dependency_parent_field VARCHAR(64) NULL,
        dependency_filter_column VARCHAR(64) NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uq_dataform_field (form_id,column_name),
        KEY idx_dataform_fields_form (form_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS dataform_relations (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(150) NOT NULL,
        source_table VARCHAR(64) NOT NULL,
        source_field VARCHAR(64) NOT NULL,
        relation_type VARCHAR(30) NOT NULL,
        target_table VARCHAR(64) NOT NULL,
        target_value_column VARCHAR(64) NOT NULL,
        target_label_column VARCHAR(64) NOT NULL,
        junction_table VARCHAR(64) NULL,
        junction_source_column VARCHAR(64) NULL,
        junction_target_column VARCHAR(64) NULL,
        widget_type VARCHAR(40) NOT NULL DEFAULT 'select',
        empty_option_label VARCHAR(150) NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function insertDynamic(PDO $pdo, string $table, array $row): int
{
    $allowed = [
        'dataform_forms' => true,
        'dataform_fields' => true,
        'dataform_relations' => true,
    ];
    if (!isset($allowed[$table])) {
        throw new RuntimeException('Unzulässige Metadatentabelle.');
    }

    $columns = array_keys($row);
    foreach ($columns as $column) {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $column)) {
            throw new RuntimeException('Ungültiger Metadatenfeldname.');
        }
    }

    $quoted = implode(',', array_map(static fn(string $c): string => "`{$c}`", $columns));
    $parameters = implode(',', array_map(static fn(string $c): string => ':' . $c, $columns));
    $stmt = $pdo->prepare("INSERT INTO `{$table}` ({$quoted}) VALUES ({$parameters})");
    $stmt->execute($row);
    return (int)$pdo->lastInsertId();
}


function analyzePackage(PDO $pdo, array $manifest): array
{
    ensureMetadata($pdo);

    $form = $manifest['form'];
    $table = $manifest['table'];
    $dependencies = $manifest['dependencies']['tables'] ?? [];
    $conflicts = [];
    $actions = [];

    $stmt = $pdo->prepare(
        "SELECT id, name, table_name FROM dataform_forms WHERE name = :name LIMIT 1"
    );
    $stmt->execute(['name' => $form['name']]);
    $existingForm = $stmt->fetch();

    if (is_array($existingForm)) {
        $sameTable = (string)$existingForm['table_name'] === (string)$form['table_name'];
        $conflicts[] = [
            'type' => $sameTable ? 'replaceable' : 'blocking',
            'object' => 'DataForm',
            'name' => (string)$form['name'],
            'message' => $sameTable
                ? 'Gleichnamige DataForm ist vorhanden und kann ersetzt werden.'
                : 'Gleichnamige DataForm verweist auf eine andere Tabelle.',
        ];
        $actions[] = [
            'object' => 'DataForm',
            'name' => (string)$form['name'],
            'action' => $sameTable ? 'replace_or_skip' : 'blocked',
        ];
    } else {
        $actions[] = [
            'object' => 'DataForm',
            'name' => (string)$form['name'],
            'action' => 'create',
        ];
    }

    $allTables = $dependencies;
    $rootFound = false;
    foreach ($allTables as $dependency) {
        if (($dependency['name'] ?? '') === ($table['name'] ?? '')) {
            $rootFound = true;
            break;
        }
    }
    if (!$rootFound) {
        $allTables[] = [
            'name' => $table['name'],
            'create_sql' => $table['create_sql'],
            'data' => $manifest['seed_data'] ?? [],
            'depth' => 0,
            'reason' => 'root',
        ];
    }

    foreach ($allTables as $dependency) {
        $name = (string)($dependency['name'] ?? '');
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $name)) {
            $conflicts[] = [
                'type' => 'blocking',
                'object' => 'Tabelle',
                'name' => $name,
                'message' => 'Ungültiger Tabellenname im Paket.',
            ];
            continue;
        }

        $exists = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table"
        );
        $exists->execute(['table' => $name]);
        $tableExists = (int)$exists->fetchColumn() > 0;

        if (!$tableExists) {
            $actions[] = [
                'object' => 'Tabelle',
                'name' => $name,
                'action' => 'create',
            ];
            continue;
        }

        $actions[] = [
            'object' => 'Tabelle',
            'name' => $name,
            'action' => 'keep',
        ];

        $incomingSql = trim((string)($dependency['create_sql'] ?? ''));
        if ($incomingSql !== '') {
            $show = $pdo->query("SHOW CREATE TABLE `{$name}`")->fetch();
            $currentSql = is_array($show) ? trim((string)(array_values($show)[1] ?? '')) : '';
            $normalize = static fn(string $sql): string =>
                strtolower((string)preg_replace('/\s+/', ' ', str_replace('`', '', $sql)));
            if ($currentSql !== '' && $normalize($currentSql) !== $normalize($incomingSql)) {
                $conflicts[] = [
                    'type' => 'warning',
                    'object' => 'Tabelle',
                    'name' => $name,
                    'message' => 'Vorhandenes Tabellenschema weicht vom Paketschema ab; es wird nicht automatisch verändert.',
                ];
            }
        }

        $dataCount = count($dependency['data'] ?? []);
        if ($dataCount > 0) {
            $actions[] = [
                'object' => 'Daten',
                'name' => $name,
                'action' => 'insert_ignore',
                'count' => $dataCount,
            ];
        }
    }

    foreach (($manifest['relations'] ?? []) as $relation) {
        $actions[] = [
            'object' => 'Relation',
            'name' => (string)($relation['name'] ?? (($relation['source_table'] ?? '') . ' → ' . ($relation['target_table'] ?? ''))),
            'action' => 'create_or_keep',
        ];
    }

    $blocking = count(array_filter(
        $conflicts,
        static fn(array $conflict): bool => $conflict['type'] === 'blocking'
    ));

    return [
        'package_id' => (string)($manifest['_package_manifest']['package_id'] ?? ''),
        'can_install' => $blocking === 0,
        'blocking_count' => $blocking,
        'conflicts' => $conflicts,
        'actions' => $actions,
        'summary' => [
            'tables' => count($allTables),
            'forms' => 1,
            'fields' => count($manifest['fields'] ?? []),
            'relations' => count($manifest['relations'] ?? []),
            'seed_rows' => count($manifest['seed_data'] ?? []),
        ],
    ];
}

function ensureInstallationLog(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS dataform_package_installations (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            package_id CHAR(32) NOT NULL,
            package_type VARCHAR(20) NOT NULL,
            package_version VARCHAR(30) NOT NULL,
            manifest_schema_version VARCHAR(20) NOT NULL,
            form_name VARCHAR(150) NOT NULL,
            table_name VARCHAR(64) NOT NULL,
            status VARCHAR(20) NOT NULL,
            preview_json LONGTEXT NULL,
            result_json LONGTEXT NULL,
            error_message TEXT NULL,
            backup_json LONGTEXT NULL,
            rollback_token CHAR(64) NULL,
            rolled_back_at DATETIME NULL,
            rollback_result_json LONGTEXT NULL,
            installed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_package_installations_package_id (package_id),
            KEY idx_package_installations_status (status),
            KEY idx_package_installations_installed_at (installed_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $columns = [
        'backup_json' => 'LONGTEXT NULL',
        'rollback_token' => 'CHAR(64) NULL',
        'rolled_back_at' => 'DATETIME NULL',
        'rollback_result_json' => 'LONGTEXT NULL',
    ];
    $check = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'dataform_package_installations'
           AND COLUMN_NAME = :column"
    );
    foreach ($columns as $column => $definition) {
        $check->execute(['column' => $column]);
        if ((int)$check->fetchColumn() === 0) {
            $pdo->exec(
                "ALTER TABLE dataform_package_installations
                 ADD COLUMN `{$column}` {$definition}"
            );
        }
    }
}

function logInstallation(
    PDO $pdo,
    array $manifest,
    string $status,
    array $preview,
    ?array $result = null,
    ?string $error = null,
    ?array $backup = null,
    ?string $rollbackToken = null
): int {
    ensureInstallationLog($pdo);
    $meta = $manifest['_package_manifest'] ?? [];
    $stmt = $pdo->prepare(
        "INSERT INTO dataform_package_installations (
            package_id, package_type, package_version,
            manifest_schema_version, form_name, table_name,
            status, preview_json, result_json, error_message,
            backup_json, rollback_token
        ) VALUES (
            :package_id, :package_type, :package_version,
            :manifest_schema_version, :form_name, :table_name,
            :status, :preview_json, :result_json, :error_message,
            :backup_json, :rollback_token
        )"
    );
    $stmt->execute([
        'package_id' => (string)($meta['package_id'] ?? ''),
        'package_type' => (string)($meta['package_type'] ?? 'import'),
        'package_version' => (string)($meta['package_version'] ?? ''),
        'manifest_schema_version' => (string)($meta['schema_version'] ?? ''),
        'form_name' => (string)($manifest['form']['name'] ?? ''),
        'table_name' => (string)($manifest['table']['name'] ?? ''),
        'status' => $status,
        'preview_json' => json_encode($preview, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'result_json' => $result === null ? null : json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'error_message' => $error,
        'backup_json' => $backup === null ? null : json_encode(
            $backup,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ),
        'rollback_token' => $rollbackToken,
    ]);
    return (int)$pdo->lastInsertId();
}


function tableExistsForPackage(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table"
    );
    $stmt->execute(['table' => $table]);
    return (int)$stmt->fetchColumn() > 0;
}

function primaryKeyColumns(PDO $pdo, string $table): array
{
    $stmt = $pdo->prepare(
        "SELECT COLUMN_NAME
         FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = :table
           AND CONSTRAINT_NAME = 'PRIMARY'
         ORDER BY ORDINAL_POSITION"
    );
    $stmt->execute(['table' => $table]);
    return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function preparePackageBackup(PDO $pdo, array $manifest): array
{
    $form = $manifest['form'];
    $tableName = (string)$manifest['table']['name'];
    $dependencies = $manifest['dependencies']['tables'] ?? [];
    $createdTables = [];

    foreach ($dependencies as $dependency) {
        $name = (string)($dependency['name'] ?? '');
        if ($name !== '' && !tableExistsForPackage($pdo, $name)) {
            $createdTables[] = $name;
        }
    }
    if (!tableExistsForPackage($pdo, $tableName) && !in_array($tableName, $createdTables, true)) {
        $createdTables[] = $tableName;
    }

    $stmt = $pdo->prepare("SELECT * FROM dataform_forms WHERE name = :name LIMIT 1");
    $stmt->execute(['name' => $form['name']]);
    $oldForm = $stmt->fetch();
    $oldFields = [];
    if (is_array($oldForm)) {
        $fields = $pdo->prepare(
            "SELECT * FROM dataform_fields WHERE form_id = :form_id ORDER BY sort_order,id"
        );
        $fields->execute(['form_id' => $oldForm['id']]);
        $oldFields = $fields->fetchAll();
    }

    $rows = [];
    $collectRows = static function (PDO $pdo, string $table, array $packageRows) use (&$rows): void {
        if ($packageRows === [] || !tableExistsForPackage($pdo, $table)) {
            return;
        }
        $keys = primaryKeyColumns($pdo, $table);
        if ($keys === []) {
            return;
        }
        foreach ($packageRows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $identity = [];
            foreach ($keys as $key) {
                if (!array_key_exists($key, $row)) {
                    $identity = [];
                    break;
                }
                $identity[$key] = $row[$key];
            }
            if ($identity !== []) {
                $rows[$table][] = $identity;
            }
        }
    };

    $collectRows($pdo, $tableName, $manifest['seed_data'] ?? []);
    foreach ($dependencies as $dependency) {
        $name = (string)($dependency['name'] ?? '');
        if ($name !== '') {
            $collectRows($pdo, $name, $dependency['data'] ?? []);
        }
    }

    return [
        'created_tables' => array_values(array_unique($createdTables)),
        'previous_form' => is_array($oldForm) ? $oldForm : null,
        'previous_fields' => $oldFields,
        'package_row_identities' => $rows,
        'installed_form_name' => (string)$form['name'],
        'installed_table_name' => $tableName,
    ];
}

function deleteRowsByIdentity(PDO $pdo, string $table, array $identities): int
{
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $table)
        || !tableExistsForPackage($pdo, $table)
    ) {
        return 0;
    }

    $deleted = 0;
    foreach ($identities as $identity) {
        if (!is_array($identity) || $identity === []) {
            continue;
        }
        $where = [];
        $params = [];
        foreach ($identity as $column => $value) {
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', (string)$column)) {
                continue 2;
            }
            $where[] = "`{$column}` <=> ?";
            $params[] = $value;
        }
        $stmt = $pdo->prepare(
            "DELETE FROM `{$table}` WHERE " . implode(' AND ', $where) . " LIMIT 1"
        );
        $stmt->execute($params);
        $deleted += $stmt->rowCount();
    }
    return $deleted;
}

function rollbackPackageInstallation(
    PDO $pdo,
    int $installationId,
    string $token,
    bool $dropCreatedTables
): array {
    ensureInstallationLog($pdo);
    $stmt = $pdo->prepare(
        "SELECT * FROM dataform_package_installations WHERE id = :id LIMIT 1"
    );
    $stmt->execute(['id' => $installationId]);
    $log = $stmt->fetch();
    if (!is_array($log)) {
        throw new RuntimeException('Das Installationsprotokoll wurde nicht gefunden.');
    }
    if (($log['status'] ?? '') !== 'success') {
        throw new RuntimeException('Nur erfolgreiche Installationen können zurückgenommen werden.');
    }
    if (!empty($log['rolled_back_at'])) {
        throw new RuntimeException('Diese Installation wurde bereits zurückgenommen.');
    }
    if (!hash_equals((string)($log['rollback_token'] ?? ''), $token)) {
        throw new RuntimeException('Der Rollback-Schlüssel ist ungültig.');
    }

    $backup = json_decode((string)($log['backup_json'] ?? ''), true);
    if (!is_array($backup)) {
        throw new RuntimeException('Die Sicherungsdaten fehlen oder sind beschädigt.');
    }

    $result = [
        'removed_form' => false,
        'restored_previous_form' => false,
        'deleted_rows' => 0,
        'dropped_tables' => [],
        'kept_created_tables' => [],
    ];

    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare("SELECT id FROM dataform_forms WHERE name = :name LIMIT 1");
        $find->execute(['name' => $backup['installed_form_name']]);
        $installedFormId = $find->fetchColumn();
        if ($installedFormId !== false) {
            $pdo->prepare("DELETE FROM dataform_fields WHERE form_id = :id")
                ->execute(['id' => $installedFormId]);
            $pdo->prepare("DELETE FROM dataform_forms WHERE id = :id")
                ->execute(['id' => $installedFormId]);
            $result['removed_form'] = true;
        }

        if (is_array($backup['previous_form'] ?? null)) {
            $oldForm = $backup['previous_form'];
            unset($oldForm['id']);
            $restoredId = insertDynamic($pdo, 'dataform_forms', $oldForm);
            foreach (($backup['previous_fields'] ?? []) as $field) {
                unset($field['id']);
                $field['form_id'] = $restoredId;
                insertDynamic($pdo, 'dataform_fields', $field);
            }
            $result['restored_previous_form'] = true;
        }

        foreach (($backup['package_row_identities'] ?? []) as $table => $identities) {
            $result['deleted_rows'] += deleteRowsByIdentity(
                $pdo,
                (string)$table,
                is_array($identities) ? $identities : []
            );
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    foreach (array_reverse($backup['created_tables'] ?? []) as $table) {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', (string)$table)) {
            continue;
        }
        if ($dropCreatedTables && tableExistsForPackage($pdo, (string)$table)) {
            $pdo->exec("DROP TABLE `{$table}`");
            $result['dropped_tables'][] = $table;
        } else {
            $result['kept_created_tables'][] = $table;
        }
    }

    $update = $pdo->prepare(
        "UPDATE dataform_package_installations
         SET status = 'rolled_back',
             rolled_back_at = NOW(),
             rollback_result_json = :result
         WHERE id = :id"
    );
    $update->execute([
        'result' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'id' => $installationId,
    ]);

    return $result;
}

function installPackage(PDO $pdo, array $manifest, ?array $backup = null): array
{
    $easyDidakRequirements = $manifest['_package_manifest']['requirements']['easyDidak'] ?? null;
    if (is_array($easyDidakRequirements) && class_exists(\EasyDidak\Core\Config::class)) {
        $currentEasyDidak = (string)\EasyDidak\Core\Config::get('app.version', 'RC.0.0.0');
        $normalizeVersion = static fn(string $version): string =>
            preg_replace('/^[^0-9]*/', '', $version) ?: '0.0.0';
        $currentNumeric = $normalizeVersion($currentEasyDidak);
        $minimumNumeric = $normalizeVersion((string)($easyDidakRequirements['min'] ?? 'RC.4.17.0'));
        $maximumNumeric = $normalizeVersion((string)($easyDidakRequirements['max_exclusive'] ?? 'RC.5.0.0'));

        if (version_compare($currentNumeric, $minimumNumeric, '<')) {
            throw new RuntimeException(
                'easyDidak ' . $currentEasyDidak
                . ' ist zu alt. Erforderlich ist mindestens '
                . $easyDidakRequirements['min'] . '.'
            );
        }
        if (version_compare($currentNumeric, $maximumNumeric, '>=')) {
            throw new RuntimeException(
                'Dieses Paket ist mit easyDidak ' . $currentEasyDidak
                . ' nicht freigegeben. Unterstützt werden Versionen unter '
                . $easyDidakRequirements['max_exclusive'] . '.'
            );
        }
    }

    $serverVersion = (string)$pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
    $isMariaDb = stripos($serverVersion, 'mariadb') !== false;
    preg_match('/[0-9]+(?:\.[0-9]+){1,2}/', $serverVersion, $match);
    $numericVersion = $match[0] ?? '0.0.0';
    $requirements = $manifest['_package_manifest']['requirements']['database'] ?? [];
    $minimum = $isMariaDb
        ? (string)($requirements['mariadb_min'] ?? '10.4.0')
        : (string)($requirements['mysql_min'] ?? '8.0.0');
    if (version_compare($numericVersion, $minimum, '<')) {
        throw new RuntimeException(
            'Die Datenbankversion ' . $serverVersion
            . ' erfüllt die Mindestanforderung ' . $minimum . ' nicht.'
        );
    }

    $form = $manifest['form'];
    $fields = $manifest['fields'];
    $table = $manifest['table'];
    $relations = $manifest['relations'] ?? [];
    $options = $manifest['options'] ?? [];

    ensureMetadata($pdo);

    $tableName = (string)$table['name'];
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $tableName)) {
        throw new RuntimeException('Das Paket enthält einen ungültigen Tabellennamen.');
    }

    $dependencies = $manifest['dependencies']['tables'] ?? [];
    foreach ($dependencies as $dependency) {
        $dependencyName = (string)($dependency['name'] ?? '');
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $dependencyName)) {
            throw new RuntimeException('Das Paket enthält eine ungültige Abhängigkeit.');
        }
        $dependencyExists = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table"
        );
        $dependencyExists->execute(['table' => $dependencyName]);
        if ((int)$dependencyExists->fetchColumn() === 0 && !empty($dependency['create_sql'])) {
            $pdo->exec((string)$dependency['create_sql']);
        }
    }

    $exists = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table"
    );
    $exists->execute(['table' => $tableName]);
    $tableExists = (int)$exists->fetchColumn() > 0;

    if (!$tableExists) {
        if (empty($options['install_table']) && empty($_POST['install_table'])) {
            throw new RuntimeException(
                'Die Zieltabelle fehlt. Aktivieren Sie „Tabellenschema installieren“.'
            );
        }
        $pdo->exec((string)$table['create_sql']);
    }

    $pdo->beginTransaction();
    try {
        foreach ($dependencies as $dependency) {
            $dependencyName = (string)($dependency['name'] ?? '');
            if ($dependencyName === $tableName || empty($dependency['data'])) {
                continue;
            }
            foreach ($dependency['data'] as $dependencyRow) {
                if (!is_array($dependencyRow) || $dependencyRow === []) {
                    continue;
                }
                $columns = array_keys($dependencyRow);
                foreach ($columns as $column) {
                    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', (string)$column)) {
                        throw new RuntimeException('Ungültige Spalte in Abhängigkeitsdaten.');
                    }
                }
                $quoted = implode(',', array_map(
                    static fn(string $column): string => "`{$column}`",
                    $columns
                ));
                $parameters = implode(',', array_fill(0, count($columns), '?'));
                $stmt = $pdo->prepare(
                    "INSERT IGNORE INTO `{$dependencyName}` ({$quoted}) VALUES ({$parameters})"
                );
                $stmt->execute(array_values($dependencyRow));
            }
        }

        $find = $pdo->prepare("SELECT id FROM dataform_forms WHERE name = :name LIMIT 1");
        $find->execute(['name' => $form['name']]);
        $existingId = $find->fetchColumn();

        if ($existingId !== false) {
            if (empty($options['replace_existing_form']) && empty($_POST['replace_existing_form'])) {
                throw new RuntimeException('Eine DataForm mit diesem Namen existiert bereits.');
            }
            $pdo->prepare("DELETE FROM dataform_fields WHERE form_id = :id")
                ->execute(['id' => $existingId]);
            $pdo->prepare("DELETE FROM dataform_forms WHERE id = :id")
                ->execute(['id' => $existingId]);
        }

        $formId = insertDynamic($pdo, 'dataform_forms', $form);
        foreach ($fields as $field) {
            $field['form_id'] = $formId;
            insertDynamic($pdo, 'dataform_fields', $field);
        }

        foreach ($relations as $relation) {
            $check = $pdo->prepare(
                "SELECT COUNT(*) FROM dataform_relations
                 WHERE source_table = :source_table
                   AND source_field = :source_field
                   AND target_table = :target_table"
            );
            $check->execute([
                'source_table' => $relation['source_table'],
                'source_field' => $relation['source_field'],
                'target_table' => $relation['target_table'],
            ]);
            if ((int)$check->fetchColumn() === 0) {
                insertDynamic($pdo, 'dataform_relations', $relation);
            }
        }

        if (!empty($manifest['seed_data'])) {
            foreach ($manifest['seed_data'] as $row) {
                $columns = array_keys($row);
                $quoted = implode(',', array_map(static fn(string $c): string => "`{$c}`", $columns));
                $params = implode(',', array_fill(0, count($columns), '?'));
                $stmt = $pdo->prepare(
                    "INSERT INTO `{$tableName}` ({$quoted}) VALUES ({$params})"
                );
                $stmt->execute(array_values($row));
            }
        }

        $pdo->commit();
        return [
            'form_id' => $formId,
            'form_name' => $form['name'],
            'table_name' => $tableName,
            'field_count' => count($fields),
            'relation_count' => count($relations),
            'backup_created_tables' => count($backup['created_tables'] ?? []),
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

$manifest = packageManifest();
$result = null;
$error = null;
$preview = null;
$installationLogId = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $pdo = null;
    try {
        $pdo = packagePdo();
        $preview = analyzePackage($pdo, $manifest);
        $action = (string)($_POST['action'] ?? 'preview');

        if ($action === 'install') {
            if (($_POST['confirmation'] ?? '') !== 'INSTALLIEREN') {
                throw new RuntimeException('Die Installation wurde nicht korrekt bestätigt.');
            }
            if (!$preview['can_install']) {
                throw new RuntimeException('Die Vorschau enthält blockierende Konflikte.');
            }
            $backup = preparePackageBackup($pdo, $manifest);
            $rollbackToken = bin2hex(random_bytes(32));
            $result = installPackage($pdo, $manifest, $backup);
            $installationLogId = logInstallation(
                $pdo,
                $manifest,
                'success',
                $preview,
                $result,
                null,
                $backup,
                $rollbackToken
            );
            $result['rollback_token'] = $rollbackToken;
        } elseif ($action === 'rollback') {
            if (($_POST['rollback_confirmation'] ?? '') !== 'ZURÜCKNEHMEN') {
                throw new RuntimeException('Der Rollback wurde nicht korrekt bestätigt.');
            }
            $rollbackId = (int)($_POST['installation_id'] ?? 0);
            $rollbackToken = (string)($_POST['rollback_token'] ?? '');
            $result = [
                'rollback' => rollbackPackageInstallation(
                    $pdo,
                    $rollbackId,
                    $rollbackToken,
                    !empty($_POST['drop_created_tables'])
                ),
                'form_name' => (string)$manifest['form']['name'],
                'field_count' => 0,
            ];
            $installationLogId = $rollbackId;
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
        if ($pdo instanceof PDO) {
            try {
                $installationLogId = logInstallation(
                    $pdo,
                    $manifest,
                    'failed',
                    is_array($preview) ? $preview : [],
                    null,
                    $error
                );
            } catch (Throwable) {
            }
        }
    }
}
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>easyDidak DataForm installieren</title>
<style>
body{font-family:Arial,sans-serif;background:#f3f4f6;margin:0;color:#202124}
main{max-width:850px;margin:40px auto;padding:0 20px}
.card{background:#fff;border:1px solid #d9dce1;border-radius:8px;padding:22px;margin:18px 0}
label{display:block;margin:14px 0;font-weight:600}
input{display:block;width:100%;box-sizing:border-box;padding:10px;margin-top:5px}
button{padding:11px 18px;font-weight:700;cursor:pointer}
.ok{border-color:#39834a;background:#eef9f0}
.error{border-color:#a40000;background:#fff0f0}
code{background:#eee;padding:2px 5px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.checkbox input{display:inline;width:auto;margin-right:8px}
@media(max-width:650px){.grid{grid-template-columns:1fr}}
</style>
</head>
<body><main>
<h1>easyDidak DataForm-Paket</h1>
<div class="card">
<h2><?= htmlspecialchars((string)$manifest['form']['name']) ?></h2>
<p>Zieltabelle: <code><?= htmlspecialchars((string)$manifest['table']['name']) ?></code></p>
<p>Felder: <?= count($manifest['fields']) ?> · Beziehungen: <?= count($manifest['relations'] ?? []) ?></p>
<p>Paket erstellt: <?= htmlspecialchars((string)$manifest['generated_at']) ?></p>
</div>

<?php if ($result): ?>
<div class="card ok">
<?php if (isset($result['rollback'])): ?>
<h2>Rollback erfolgreich</h2>
<p>Die Paketinstallation wurde zurückgenommen.</p>
<p>Entfernte Paketdatensätze: <?= (int)$result['rollback']['deleted_rows'] ?> ·
Gelöschte Tabellen: <?= count($result['rollback']['dropped_tables']) ?></p>
<?php else: ?>
<h2>Installation erfolgreich</h2>
<p>DataForm <strong><?= htmlspecialchars($result['form_name']) ?></strong> wurde mit
<?= (int)$result['field_count'] ?> Feldern installiert.</p>
<?php if ($installationLogId): ?><p>Installationsprotokoll-ID: <code><?= (int)$installationLogId ?></code></p><?php endif; ?>
<div class="card">
<h3>Rollback-Schlüssel sichern</h3>
<p>Dieser Schlüssel wird für eine kontrollierte Rücknahme benötigt:</p>
<p><code style="word-break:break-all"><?= htmlspecialchars((string)$result['rollback_token']) ?></code></p>
<form method="post">
<input type="hidden" name="action" value="rollback">
<input type="hidden" name="installation_id" value="<?= (int)$installationLogId ?>">
<input type="hidden" name="rollback_token" value="<?= htmlspecialchars((string)$result['rollback_token']) ?>">
<label class="checkbox"><input type="checkbox" name="drop_created_tables" value="1">
Vom Paket neu angelegte Tabellen nach der Datenbereinigung ebenfalls löschen</label>
<label>Zur Bestätigung <code>ZURÜCKNEHMEN</code> eingeben
<input name="rollback_confirmation" autocomplete="off"></label>
<button type="submit">Installation zurücknehmen</button>
</form>
</div>
<?php endif; ?>
<p><strong>Löschen Sie diese Installationsdatei nach Abschluss aller Prüfungen vom Server.</strong></p>
</div>
<?php elseif ($error): ?>
<div class="card error"><strong>Installation fehlgeschlagen:</strong><br><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if (!$result): ?>
<form method="post" class="card">
<h2>Datenbankverbindung</h2>
<p>Liegt die Datei im Stammverzeichnis einer easyDidak-Installation, wird deren Konfiguration automatisch verwendet. Andernfalls gelten die folgenden Angaben.</p>
<div class="grid">
<label>Host<input name="db_host" value="<?= htmlspecialchars((string)($_POST['db_host'] ?? '127.0.0.1')) ?>"></label>
<label>Port<input type="number" name="db_port" value="<?= htmlspecialchars((string)($_POST['db_port'] ?? '3306')) ?>"></label>
<label>Datenbank<input name="db_name" value="<?= htmlspecialchars((string)($_POST['db_name'] ?? '')) ?>"></label>
<label>Benutzer<input name="db_user" value="<?= htmlspecialchars((string)($_POST['db_user'] ?? 'root')) ?>"></label>
</div>
<label>Passwort<input type="password" name="db_password"></label>
<label class="checkbox"><input type="checkbox" name="install_table" value="1" <?= !empty($manifest['options']['install_table'])?'checked':'' ?>>Tabellenschema installieren, falls die Tabelle fehlt</label>
<label class="checkbox"><input type="checkbox" name="replace_existing_form" value="1" <?= !empty($manifest['options']['replace_existing_form'])?'checked':'' ?>>Bestehende gleichnamige DataForm ersetzen</label>
<?php if ($preview): ?>
<div class="card">
<h2>Importvorschau</h2>
<p>
<?= (int)$preview['summary']['tables'] ?> Tabellen ·
<?= (int)$preview['summary']['forms'] ?> DataForm ·
<?= (int)$preview['summary']['fields'] ?> Felder ·
<?= (int)$preview['summary']['relations'] ?> Relationen
</p>
<?php if ($preview['conflicts']): ?>
<h3>Konflikte und Hinweise</h3>
<ul>
<?php foreach ($preview['conflicts'] as $conflict): ?>
<li><strong><?= htmlspecialchars(strtoupper((string)$conflict['type'])) ?>:</strong>
<?= htmlspecialchars((string)$conflict['object']) ?>
<code><?= htmlspecialchars((string)$conflict['name']) ?></code> –
<?= htmlspecialchars((string)$conflict['message']) ?></li>
<?php endforeach; ?>
</ul>
<?php else: ?><p class="ok">Keine Konflikte erkannt.</p><?php endif; ?>
<h3>Geplante Aktionen</h3>
<ul>
<?php foreach ($preview['actions'] as $planned): ?>
<li><?= htmlspecialchars((string)$planned['object']) ?>
<code><?= htmlspecialchars((string)$planned['name']) ?></code>:
<?= htmlspecialchars((string)$planned['action']) ?>
<?= isset($planned['count']) ? ' (' . (int)$planned['count'] . ')' : '' ?></li>
<?php endforeach; ?>
</ul>
</div>
<?php endif; ?>

<?php if ($preview && $preview['can_install']): ?>
<input type="hidden" name="action" value="install">
<label>Zur Bestätigung <code>INSTALLIEREN</code> eingeben
<input name="confirmation" required autocomplete="off"></label>
<button type="submit">Geprüftes Paket installieren</button>
<?php else: ?>
<input type="hidden" name="action" value="preview">
<button type="submit">Import prüfen und Vorschau anzeigen</button>
<?php endif; ?>
</form>
<?php endif; ?>
</main></body></html>
PHP;

        return str_replace('__PAYLOAD__', $payload, $template);
    }
}
