<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use PDO;
use RuntimeException;
use Throwable;

final class PackageImportManager
{
    private readonly int $maxUploadBytes;
    private readonly int $maxDecodedBytes;
    private readonly int $maxJsonBytes;
    private readonly int $stagingTtlSeconds;

    public function __construct(private PDO $pdo, private string $storagePath)
    {
        if (!is_dir($storagePath) && !mkdir($storagePath, 0750, true) && !is_dir($storagePath)) {
            throw new RuntimeException('Importverzeichnis konnte nicht erstellt werden.');
        }
        @chmod($storagePath, 0750);
        $this->protectStorageDirectory();
        $this->maxUploadBytes = $this->envInt('PACKAGE_MAX_UPLOAD_BYTES', PackageSecurityPolicy::DEFAULT_MAX_UPLOAD_BYTES, 1024, 50 * 1024 * 1024);
        $this->maxDecodedBytes = $this->envInt('PACKAGE_MAX_DECODED_BYTES', PackageSecurityPolicy::DEFAULT_MAX_DECODED_BYTES, 1024, 100 * 1024 * 1024);
        $this->maxJsonBytes = $this->envInt('PACKAGE_MAX_JSON_BYTES', PackageSecurityPolicy::DEFAULT_MAX_JSON_BYTES, 1024, 50 * 1024 * 1024);
        $this->stagingTtlSeconds = $this->envInt('PACKAGE_STAGING_TTL_SECONDS', 3600, 300, 86400);
        $this->cleanupExpiredStagedFiles();
        $this->ensureLogTable();
    }

    /** @return array{token:string,filename:string,size:int,sha256:string,manifest:array<string,mixed>,preview:array<string,mixed>} */
    public function stageUploadedFile(array $file): array
    {
        PackageSecurityPolicy::validateUploadMetadata($file, $this->maxUploadBytes);
        $tmp = (string)($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmp) && !is_file($tmp)) {
            throw new RuntimeException('Die temporäre Upload-Datei fehlt.');
        }
        PackageSecurityPolicy::validateDetectedMime($tmp);

        $content = file_get_contents($tmp, false, null, 0, $this->maxUploadBytes + 1);
        if ($content === false) {
            throw new RuntimeException('Die Paketdatei konnte nicht gelesen werden.');
        }
        if (strlen($content) > $this->maxUploadBytes) {
            throw new RuntimeException('Die Paketdatei überschreitet das konfigurierte Uploadlimit.');
        }
        PackageSecurityPolicy::validateInstallerContainer($content);

        $envelope = $this->decodeInstaller($content);
        $this->validateEnvelope($envelope);

        $token = bin2hex(random_bytes(24));
        $path = $this->path($token);
        $handle = @fopen($path, 'xb');
        if ($handle === false) {
            throw new RuntimeException('Die sichere Staging-Datei konnte nicht exklusiv angelegt werden.');
        }
        try {
            if (!flock($handle, LOCK_EX) || fwrite($handle, $content) !== strlen($content) || !fflush($handle)) {
                throw new RuntimeException('Das Paket konnte nicht vollständig zwischengespeichert werden.');
            }
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
        @chmod($path, 0640);

        return [
            'token' => $token,
            'filename' => basename((string)($file['name'] ?? 'package.php')),
            'size' => strlen($content),
            'sha256' => hash('sha256', $content),
            'manifest' => $envelope['manifest'],
            'preview' => $this->preview($envelope['payload']),
        ];
    }

    /** @return array<string,mixed> */
    public function staged(string $token): array
    {
        $content = $this->readStaged($token);
        $envelope = $this->decodeInstaller($content);
        $this->validateEnvelope($envelope);
        $payload = $envelope['payload'];
        $payload['_package_manifest'] = $envelope['manifest'];
        $payload['_package_integrity'] = $envelope['integrity'];

        return [
            'token' => $token,
            'size' => strlen($content),
            'sha256' => hash('sha256', $content),
            'manifest' => $envelope['manifest'],
            'payload' => $payload,
            'preview' => $this->preview($payload),
        ];
    }

    /** @return array<string,mixed> */
    public function install(string $token, bool $replaceExisting, bool $installTables): array
    {
        $staged = $this->staged($token);
        $payload = $staged['payload'];
        $preview = $staged['preview'];

        if (!$preview['can_install']) {
            throw new RuntimeException('Das Paket enthält blockierende Konflikte.');
        }

        $createdTables = [];
        $oldForm = null;
        $oldFields = [];
        $rollbackToken = bin2hex(random_bytes(32));
        $insertedRows = [];
        $skippedRows = [];
        $dataWarnings = [];

        $form = $payload['form'];
        $fields = $payload['fields'] ?? [];
        $table = $payload['table'];
        $dependencies = $payload['dependencies']['tables'] ?? [];
        $relations = $payload['relations'] ?? [];

        $find = $this->pdo->prepare("SELECT * FROM dataform_forms WHERE name=? LIMIT 1");
        $find->execute([(string)$form['name']]);
        $oldForm = $find->fetch();
        if (is_array($oldForm)) {
            if (!$replaceExisting) {
                throw new RuntimeException('Eine gleichnamige DataForm ist bereits vorhanden.');
            }
            $s = $this->pdo->prepare("SELECT * FROM dataform_fields WHERE form_id=? ORDER BY sort_order,id");
            $s->execute([(int)$oldForm['id']]);
            $oldFields = $s->fetchAll();
        }

        foreach ($dependencies as $dep) {
            $name = $this->identifier((string)($dep['name'] ?? ''));
            if (!$this->tableExists($name)) {
                if (!$installTables || empty($dep['create_sql'])) {
                    throw new RuntimeException("Abhängigkeitstabelle {$name} fehlt.");
                }
                $this->pdo->exec((string)$dep['create_sql']);
                $createdTables[] = $name;
            }
        }

        $root = $this->identifier((string)$table['name']);
        if (!$this->tableExists($root)) {
            if (!$installTables) {
                throw new RuntimeException('Die Haupttabelle fehlt.');
            }
            $this->pdo->exec((string)$table['create_sql']);
            $createdTables[] = $root;
        }

        $this->pdo->beginTransaction();
        try {
            if (is_array($oldForm)) {
                $this->pdo->prepare("DELETE FROM dataform_fields WHERE form_id=?")->execute([(int)$oldForm['id']]);
                $this->pdo->prepare("DELETE FROM dataform_forms WHERE id=?")->execute([(int)$oldForm['id']]);
            }

            $formId = $this->insertDynamic('dataform_forms', $this->clean($form, ['id']));
            foreach ($fields as $field) {
                $field = $this->clean($field, ['id','form_id']);
                $field['form_id'] = $formId;
                $this->insertDynamic('dataform_fields', $field);
            }

            if ($this->tableExists('dataform_relations')) {
                foreach ($relations as $rel) {
                    $check=$this->pdo->prepare("SELECT COUNT(*) FROM dataform_relations WHERE source_table=? AND source_field=? AND target_table=?");
                    $check->execute([(string)$rel['source_table'],(string)$rel['source_field'],(string)$rel['target_table']]);
                    if ((int)$check->fetchColumn()===0) {
                        $this->insertDynamic('dataform_relations',$this->clean($rel,['id']));
                    }
                }
            }

            foreach ($dependencies as $dep) {
                $name = $this->identifier((string)$dep['name']);
                foreach (($dep['data'] ?? []) as $row) {
                    if (!is_array($row) || $row === []) {
                        continue;
                    }
                    $tracked = $this->insertTracked($name, $row, in_array($name, $createdTables, true));
                    if ($tracked['status'] === 'inserted') {
                        $insertedRows[$name][] = $tracked['identity'];
                    } elseif ($tracked['status'] === 'existing') {
                        $skippedRows[$name][] = $tracked['identity'];
                    } else {
                        $dataWarnings[] = $tracked['message'];
                    }
                }
            }
            foreach (($payload['seed_data'] ?? []) as $row) {
                if (!is_array($row) || $row === []) {
                    continue;
                }
                $tracked = $this->insertTracked($root, $row, in_array($root, $createdTables, true));
                if ($tracked['status'] === 'inserted') {
                    $insertedRows[$root][] = $tracked['identity'];
                } elseif ($tracked['status'] === 'existing') {
                    $skippedRows[$root][] = $tracked['identity'];
                } else {
                    $dataWarnings[] = $tracked['message'];
                }
            }

            $backup=[
                'backup_version'=>'2.0',
                'created_tables'=>$createdTables,
                'previous_form'=>is_array($oldForm)?$oldForm:null,
                'previous_fields'=>$oldFields,
                'installed_form_name'=>(string)$form['name'],
                'inserted_rows'=>$insertedRows,
                'skipped_existing_rows'=>$skippedRows,
                'data_warnings'=>$dataWarnings,
            ];
            $logId=$this->log($payload,'success',$preview,[
                'form_id'=>$formId,
                'created_tables'=>$createdTables,
                'inserted_row_count'=>$this->countTrackedRows($insertedRows),
                'skipped_row_count'=>$this->countTrackedRows($skippedRows),
                'data_warnings'=>$dataWarnings,
            ],null,$backup,$rollbackToken);
            $this->pdo->commit();
            @unlink($this->path($token));
            return [
                'log_id'=>$logId,
                'form_id'=>$formId,
                'rollback_token'=>$rollbackToken,
                'created_tables'=>$createdTables,
                'inserted_row_count'=>$this->countTrackedRows($insertedRows),
                'skipped_row_count'=>$this->countTrackedRows($skippedRows),
                'data_warnings'=>$dataWarnings,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            $this->log($payload,'failed',$preview,null,$e->getMessage(),null,null);
            throw $e;
        }
    }


    /** @return list<array<string,mixed>> */
    public function installationHistory(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        return $this->pdo->query(
            "SELECT id, package_id, package_type, package_version,
                    manifest_schema_version, form_name, table_name,
                    status, error_message, installed_at, rolled_back_at,
                    CASE WHEN backup_json IS NULL OR backup_json = '' THEN 0 ELSE 1 END AS has_backup,
                    CASE WHEN rollback_token IS NULL OR rollback_token = '' THEN 0 ELSE 1 END AS has_rollback_token
             FROM dataform_package_installations
             ORDER BY id DESC
             LIMIT {$limit}"
        )->fetchAll();
    }

    /** @return array<string,mixed> */
    public function installationDetail(int $id): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM dataform_package_installations WHERE id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            throw new RuntimeException('Das Installationsprotokoll wurde nicht gefunden.');
        }

        foreach (['preview_json','result_json','backup_json','rollback_result_json'] as $key) {
            $decoded = null;
            if (!empty($row[$key])) {
                $decoded = json_decode((string)$row[$key], true);
            }
            $row[$key . '_decoded'] = is_array($decoded) ? $decoded : null;
        }
        return $row;
    }

    /** @return array<string,mixed> */
    public function rollback(int $id, string $token, bool $dropCreatedTables): array
    {
        $log = $this->installationDetail($id);
        if ((string)$log['status'] !== 'success') {
            throw new RuntimeException('Nur erfolgreiche Installationen können zurückgenommen werden.');
        }
        if (!empty($log['rolled_back_at'])) {
            throw new RuntimeException('Diese Installation wurde bereits zurückgenommen.');
        }
        if (!hash_equals((string)($log['rollback_token'] ?? ''), $token)) {
            throw new RuntimeException('Der Rollback-Schlüssel ist ungültig.');
        }

        $backup = $log['backup_json_decoded'];
        if (!is_array($backup)) {
            throw new RuntimeException('Die Sicherungsdaten fehlen oder sind beschädigt.');
        }

        $result = [
            'removed_form' => false,
            'restored_previous_form' => false,
            'dropped_tables' => [],
            'kept_tables' => [],
            'deleted_inserted_rows' => 0,
            'missing_inserted_rows' => 0,
            'changed_inserted_rows' => 0,
            'data_conflicts' => [],
        ];

        $this->pdo->beginTransaction();
        try {
            $find = $this->pdo->prepare(
                "SELECT id FROM dataform_forms WHERE name = ? LIMIT 1"
            );
            $find->execute([(string)$backup['installed_form_name']]);
            $currentId = $find->fetchColumn();

            if ($currentId !== false) {
                $this->pdo->prepare(
                    "DELETE FROM dataform_fields WHERE form_id = ?"
                )->execute([(int)$currentId]);
                $this->pdo->prepare(
                    "DELETE FROM dataform_forms WHERE id = ?"
                )->execute([(int)$currentId]);
                $result['removed_form'] = true;
            }

            if (is_array($backup['previous_form'] ?? null)) {
                $oldForm = $this->clean($backup['previous_form'], ['id']);
                $oldId = $this->insertDynamic('dataform_forms', $oldForm);
                foreach (($backup['previous_fields'] ?? []) as $field) {
                    if (!is_array($field)) {
                        continue;
                    }
                    $field = $this->clean($field, ['id','form_id']);
                    $field['form_id'] = $oldId;
                    $this->insertDynamic('dataform_fields', $field);
                }
                $result['restored_previous_form'] = true;
            }

            foreach (($backup['inserted_rows'] ?? []) as $table => $identities) {
                if (in_array($table, $backup['created_tables'] ?? [], true) && $dropCreatedTables) {
                    continue;
                }
                foreach ((array)$identities as $identityRecord) {
                    $deleteResult = $this->deleteTrackedRow(
                        (string)$table,
                        is_array($identityRecord) ? $identityRecord : []
                    );
                    if ($deleteResult['status'] === 'deleted') {
                        $result['deleted_inserted_rows']++;
                    } elseif ($deleteResult['status'] === 'missing') {
                        $result['missing_inserted_rows']++;
                    } else {
                        $result['changed_inserted_rows']++;
                        $result['data_conflicts'][] = $deleteResult['message'];
                    }
                }
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        foreach (array_reverse($backup['created_tables'] ?? []) as $table) {
            $table = $this->identifier((string)$table);
            if (!$this->tableExists($table)) {
                continue;
            }
            if ($dropCreatedTables) {
                $this->pdo->exec("DROP TABLE `{$table}`");
                $result['dropped_tables'][] = $table;
            } else {
                $result['kept_tables'][] = $table;
            }
        }

        $stmt = $this->pdo->prepare(
            "UPDATE dataform_package_installations
             SET status='rolled_back',
                 rolled_back_at=NOW(),
                 rollback_result_json=?
             WHERE id=?"
        );
        $stmt->execute([
            json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $id,
        ]);

        return $result;
    }

    /** @return array<string,mixed> */
    public function preview(array $payload): array
    {
        $conflicts=[];$actions=[];
        $form=$payload['form'];$table=$payload['table'];
        $stmt=$this->pdo->prepare("SELECT id,table_name FROM dataform_forms WHERE name=? LIMIT 1");
        $stmt->execute([(string)$form['name']]);
        $existing=$stmt->fetch();
        if (is_array($existing)) {
            $same=(string)$existing['table_name']===(string)$form['table_name'];
            $conflicts[]=['type'=>$same?'replaceable':'blocking','object'=>'DataForm','name'=>(string)$form['name'],'message'=>$same?'Gleichnamige DataForm kann ersetzt werden.':'Gleichnamige DataForm verweist auf eine andere Tabelle.'];
        }
        $tables=$payload['dependencies']['tables']??[];
        $names=array_column($tables,'name');
        if(!in_array($table['name'],$names,true)) $tables[]=$table;
        foreach($tables as $dep){
            $name=$this->identifier((string)$dep['name']);
            $exists=$this->tableExists($name);
            $actions[]=['object'=>'Tabelle','name'=>$name,'action'=>$exists?'keep':'create'];
            if($exists && !empty($dep['create_sql'])){
                $row=$this->pdo->query("SHOW CREATE TABLE `{$name}`")->fetch();
                $current=is_array($row)?(string)(array_values($row)[1]??''):'';
                $norm=static fn(string $s):string=>strtolower((string)preg_replace('/\s+/',' ',str_replace('`','',$s)));
                if($current!=='' && $norm($current)!==$norm((string)$dep['create_sql'])){
                    $conflicts[]=['type'=>'warning','object'=>'Tabelle','name'=>$name,'message'=>'Vorhandenes Schema weicht vom Paketschema ab.'];
                }
            }
        }
        $blocking=count(array_filter($conflicts,fn(array $c):bool=>$c['type']==='blocking'));
        return ['can_install'=>$blocking===0,'blocking_count'=>$blocking,'conflicts'=>$conflicts,'actions'=>$actions,'summary'=>[
            'forms'=>1,'fields'=>count($payload['fields']??[]),'relations'=>count($payload['relations']??[]),'tables'=>count($tables)
        ]];
    }

    private function decodeInstaller(string $content): array
    {
        if (!preg_match("/const EASYDIDAK_PACKAGE_PAYLOAD\\s*=\\s*'([^']+)'/", $content, $m)
            && !preg_match("/const EASYDIDAK_STANDALONE_PAYLOAD\\s*=\\s*'([^']+)'/", $content, $m)) {
            throw new RuntimeException('In der Datei wurde keine easyDidak-Paketnutzlast gefunden.');
        }
        if (strlen($m[1]) > (int)ceil($this->maxDecodedBytes * 1.5)) {
            throw new RuntimeException('Die kodierte Paketnutzlast ist zu groß.');
        }
        $raw=base64_decode($m[1],true);
        if ($raw === false || strlen($raw) > $this->maxDecodedBytes) {
            throw new RuntimeException('Paketnutzlast beschädigt oder zu groß.');
        }
        $json=gzdecode($raw, $this->maxJsonBytes);
        if($json===false || strlen($json) > $this->maxJsonBytes) throw new RuntimeException('Paketnutzlast beschädigt oder entpackt zu groß.');
        $data=json_decode($json,true,PackageSecurityPolicy::DEFAULT_MAX_NESTING_DEPTH,JSON_THROW_ON_ERROR);
        if(!is_array($data)) throw new RuntimeException('Paketmanifest fehlt.');
        return $data;
    }

    private function validateEnvelope(array $e): void
    {
        PackageSecurityPolicy::validateEnvelopeStructure($e);
        PackageSecurityPolicy::verifyEnvelopeChecksums($e);
    }

    public function discard(string $token): void
    {
        $path = $this->path($token);
        if (is_file($path) && !@unlink($path)) {
            throw new RuntimeException('Die vorbereitete Paketdatei konnte nicht entfernt werden.');
        }
    }

    private function cleanupExpiredStagedFiles(): void
    {
        $cutoff = time() - $this->stagingTtlSeconds;
        foreach (glob(rtrim($this->storagePath, '/\\') . DIRECTORY_SEPARATOR . '*.package') ?: [] as $file) {
            $mtime = @filemtime($file);
            if ($mtime !== false && $mtime < $cutoff) {
                @unlink($file);
            }
        }
    }

    private function protectStorageDirectory(): void
    {
        $htaccess = rtrim($this->storagePath, '/\\') . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "Require all denied\nDeny from all\n", LOCK_EX);
        }
        $index = rtrim($this->storagePath, '/\\') . DIRECTORY_SEPARATOR . 'index.html';
        if (!is_file($index)) {
            @file_put_contents($index, '', LOCK_EX);
        }
    }

    private function envInt(string $name, int $default, int $min, int $max): int
    {
        $value = getenv($name);
        if ($value === false || !preg_match('/^\d+$/', $value)) {
            return $default;
        }
        return max($min, min($max, (int)$value));
    }

    private function ensureLogTable(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS dataform_package_installations (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, package_id CHAR(32) NOT NULL,
          package_type VARCHAR(20) NOT NULL, package_version VARCHAR(30) NOT NULL,
          manifest_schema_version VARCHAR(20) NOT NULL, form_name VARCHAR(150) NOT NULL,
          table_name VARCHAR(64) NOT NULL, status VARCHAR(20) NOT NULL,
          preview_json LONGTEXT NULL,result_json LONGTEXT NULL,error_message TEXT NULL,
          backup_json LONGTEXT NULL,rollback_token CHAR(64) NULL,rolled_back_at DATETIME NULL,
          rollback_result_json LONGTEXT NULL,installed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY(id),KEY idx_package_installations_package_id(package_id),
          KEY idx_package_installations_status(status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    private function log(array $p,string $status,array $preview,?array $result,?string $error,?array $backup,?string $token): int
    {
        $stmt=$this->pdo->prepare("INSERT INTO dataform_package_installations
        (package_id,package_type,package_version,manifest_schema_version,form_name,table_name,status,preview_json,result_json,error_message,backup_json,rollback_token)
        VALUES(?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
          (string)($p['_package_manifest']['package_id']??$p['package_id']??''),
          'import',(string)($p['_package_manifest']['package_version']??'1.0.0'),
          (string)($p['_package_manifest']['schema_version']??'2.0'),
          (string)$p['form']['name'],(string)$p['table']['name'],$status,
          json_encode($preview,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),
          $result?json_encode($result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES):null,
          $error,$backup?json_encode($backup,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES):null,$token
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    private function insertDynamic(string $table,array $row): int
    {
        $table=$this->identifier($table);$cols=array_keys($row);
        foreach($cols as $c)$this->identifier((string)$c);
        $sql="INSERT INTO `{$table}` (`".implode('`,`',$cols)."`) VALUES(".implode(',',array_fill(0,count($cols),'?')).")";
        $this->pdo->prepare($sql)->execute(array_values($row));
        return (int)$this->pdo->lastInsertId();
    }

    /** @return list<string> */
    private function primaryKeyColumns(string $table): array
    {
        $table = $this->identifier($table);
        $stmt = $this->pdo->prepare(
            "SELECT COLUMN_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND CONSTRAINT_NAME = 'PRIMARY'
             ORDER BY ORDINAL_POSITION"
        );
        $stmt->execute([$table]);
        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return array<string,mixed>|null */
    private function selectByIdentity(string $table, array $identity): ?array
    {
        $table = $this->identifier($table);
        if ($identity === []) {
            return null;
        }
        $where = [];
        $params = [];
        foreach ($identity as $column => $value) {
            $column = $this->identifier((string)$column);
            $where[] = "`{$column}` <=> ?";
            $params[] = $value;
        }
        $stmt = $this->pdo->prepare(
            "SELECT * FROM `{$table}` WHERE " . implode(' AND ', $where) . " LIMIT 1"
        );
        $stmt->execute($params);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /** @return array{status:string,identity:array<string,mixed>,message:string} */
    private function insertTracked(string $table, array $row, bool $tableWasCreated): array
    {
        $table = $this->identifier($table);
        $columns = array_keys($row);
        foreach ($columns as $column) {
            $this->identifier((string)$column);
        }

        $primary = $this->primaryKeyColumns($table);
        if ($primary === [] && !$tableWasCreated) {
            throw new RuntimeException(
                "Datensätze für die vorhandene Tabelle {$table} können nicht sicher importiert werden, "
                . 'weil kein Primärschlüssel vorhanden ist.'
            );
        }

        $identity = [];
        $completeIdentity = $primary !== [];
        foreach ($primary as $column) {
            if (!array_key_exists($column, $row)) {
                $completeIdentity = false;
                break;
            }
            $identity[$column] = $row[$column];
        }

        if ($completeIdentity && $this->selectByIdentity($table, $identity) !== null) {
            return [
                'status' => 'existing',
                'identity' => [
                    'key' => $identity,
                    'row_sha256' => hash('sha256', PackageManifest::canonicalJson($row)),
                ],
                'message' => "Datensatz in {$table} war bereits vorhanden und wurde übersprungen.",
            ];
        }

        $quoted = implode('`,`', $columns);
        $parameters = implode(',', array_fill(0, count($columns), '?'));
        $stmt = $this->pdo->prepare(
            "INSERT IGNORE INTO `{$table}` (`{$quoted}`) VALUES ({$parameters})"
        );
        $stmt->execute(array_values($row));

        if ($stmt->rowCount() < 1) {
            return [
                'status' => 'existing',
                'identity' => [
                    'key' => $identity,
                    'row_sha256' => hash('sha256', PackageManifest::canonicalJson($row)),
                ],
                'message' => "Datensatz in {$table} wurde durch einen Schlüsselkonflikt übersprungen.",
            ];
        }

        if (!$completeIdentity && count($primary) === 1) {
            $lastId = $this->pdo->lastInsertId();
            if ($lastId !== '0' && $lastId !== '') {
                $identity = [$primary[0] => $lastId];
                $completeIdentity = true;
            }
        }

        if (!$completeIdentity) {
            if (!$tableWasCreated) {
                throw new RuntimeException(
                    "Der neu eingefügte Datensatz in {$table} besitzt keine sicher erfassbare Primärschlüsselidentität."
                );
            }
            return [
                'status' => 'inserted',
                'identity' => [
                    'key' => [],
                    'row' => $row,
                    'row_sha256' => hash('sha256', PackageManifest::canonicalJson($row)),
                ],
                'message' => '',
            ];
        }

        $stored = $this->selectByIdentity($table, $identity);
        if ($stored === null) {
            throw new RuntimeException("Der eingefügte Datensatz in {$table} konnte nicht verifiziert werden.");
        }

        return [
            'status' => 'inserted',
            'identity' => [
                'key' => $identity,
                'row_sha256' => hash('sha256', PackageManifest::canonicalJson($stored)),
            ],
            'message' => '',
        ];
    }

    /** @return array{status:string,message:string} */
    private function deleteTrackedRow(string $table, array $identityRecord): array
    {
        $table = $this->identifier($table);
        $key = $identityRecord['key'] ?? null;
        $expectedHash = (string)($identityRecord['row_sha256'] ?? '');
        if (!is_array($key) || $expectedHash === '') {
            return [
                'status' => 'changed',
                'message' => "Für einen Paketdatensatz in {$table} fehlen sichere Identitätsdaten.",
            ];
        }

        if ($key === []) {
            $row = $identityRecord['row'] ?? null;
            if (!is_array($row) || $row === []) {
                return [
                    'status' => 'changed',
                    'message' => "Für einen Paketdatensatz in {$table} fehlt die gesicherte Zeilenkopie.",
                ];
            }
            $where = [];
            $params = [];
            foreach ($row as $column => $value) {
                $column = $this->identifier((string)$column);
                $where[] = "`{$column}` <=> ?";
                $params[] = $value;
            }
            $countStmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM `{$table}` WHERE " . implode(' AND ', $where)
            );
            $countStmt->execute($params);
            $matches = (int)$countStmt->fetchColumn();
            if ($matches === 0) {
                return ['status' => 'missing', 'message' => ''];
            }
            if ($matches !== 1) {
                return [
                    'status' => 'changed',
                    'message' => "Paketdatensatz in {$table} ist ohne Primärschlüssel nicht mehr eindeutig.",
                ];
            }
            $delete = $this->pdo->prepare(
                "DELETE FROM `{$table}` WHERE " . implode(' AND ', $where) . " LIMIT 1"
            );
            $delete->execute($params);
            return [
                'status' => $delete->rowCount() === 1 ? 'deleted' : 'missing',
                'message' => '',
            ];
        }

        $current = $this->selectByIdentity($table, $key);
        if ($current === null) {
            return [
                'status' => 'missing',
                'message' => "Paketdatensatz in {$table} ist bereits nicht mehr vorhanden.",
            ];
        }

        $currentHash = hash('sha256', PackageManifest::canonicalJson($current));
        if (!hash_equals($expectedHash, $currentHash)) {
            return [
                'status' => 'changed',
                'message' => "Paketdatensatz in {$table} wurde nach dem Import verändert und deshalb nicht gelöscht.",
            ];
        }

        $where = [];
        $params = [];
        foreach ($key as $column => $value) {
            $column = $this->identifier((string)$column);
            $where[] = "`{$column}` <=> ?";
            $params[] = $value;
        }
        $stmt = $this->pdo->prepare(
            "DELETE FROM `{$table}` WHERE " . implode(' AND ', $where) . " LIMIT 1"
        );
        $stmt->execute($params);

        return [
            'status' => $stmt->rowCount() === 1 ? 'deleted' : 'missing',
            'message' => '',
        ];
    }

    private function countTrackedRows(array $tables): int
    {
        $count = 0;
        foreach ($tables as $rows) {
            $count += is_array($rows) ? count($rows) : 0;
        }
        return $count;
    }

    private function tableExists(string $table): bool
    {
        $stmt=$this->pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
        $stmt->execute([$table]);return (int)$stmt->fetchColumn()>0;
    }

    private function clean(array $row,array $remove): array {foreach($remove as $k)unset($row[$k]);return $row;}
    private function identifier(string $v): string {if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/',$v))throw new RuntimeException('Ungültiger SQL-Bezeichner: '.$v);return $v;}
    private function path(string $token): string {if(!preg_match('/^[a-f0-9]{48}$/',$token))throw new RuntimeException('Ungültiges Importtoken.');return rtrim($this->storagePath,'/\\').DIRECTORY_SEPARATOR.$token.'.package';}
    private function readStaged(string $token): string {$c=@file_get_contents($this->path($token));if($c===false)throw new RuntimeException('Das vorbereitete Paket wurde nicht gefunden.');return $c;}
}
