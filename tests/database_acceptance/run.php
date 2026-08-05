<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/tests/support/load_env.php';
dataformLoadEnvFile($root . '/.env.target');
$release = $root . '/database/releases/phase19';
$host = dataformEnv('EASYDIDAK_TEST_HOST', 'DB_HOST', '127.0.0.1');
$port = (int)dataformEnv('EASYDIDAK_TEST_PORT', 'DB_PORT', '3306');
$user = dataformEnv('EASYDIDAK_TEST_USER', 'DB_USERNAME', 'root');
$pass = dataformEnv('EASYDIDAK_TEST_PASSWORD', 'DB_PASSWORD', '');
$prefix = dataformEnv('EASYDIDAK_TEST_PREFIX', null, 'dataform_rc5_test');
if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,40}$/', $prefix) || !str_contains(strtolower($prefix), 'test')) { fwrite(STDERR, "Unsicheres Testpräfix: Es muss gültig sein und 'test' enthalten.\n"); exit(2); }
if (strtoupper(dataformEnv('EASYDIDAK_TEST_ALLOW_DESTRUCTIVE', null, 'NO')) !== 'YES') { fwrite(STDERR, "Destruktiver Testlauf nicht freigegeben. Setzen Sie EASYDIDAK_TEST_ALLOW_DESTRUCTIVE=YES in .env.target.\n"); exit(4); }
$opt=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
try { $server=new PDO("mysql:host=$host;port=$port;charset=utf8mb4",$user,$pass,$opt); }
catch(Throwable $e){ fwrite(STDERR,"Keine MariaDB-Verbindung: {$e->getMessage()}\n"); exit(3); }
$dbs=['clean'=>$prefix.'_clean','demo'=>$prefix.'_demo','upgrade'=>$prefix.'_upgrade'];
try {
foreach($dbs as $db){$server->exec("DROP DATABASE IF EXISTS `$db`");$server->exec("CREATE DATABASE `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");}
$pdo=function(string $db)use($host,$port,$user,$pass,$opt):PDO{return new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4",$user,$pass,$opt);};
$splitSqlStatements = static function (string $sql): array {
    $statements = [];
    $buffer = '';
    $quote = null;
    $escaped = false;
    $length = strlen($sql);
    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';

        if ($quote === null && $char === '-' && $next === '-' && ($i === 0 || ctype_space($sql[$i - 1]))) {
            while ($i < $length && $sql[$i] !== "\n") { $i++; }
            $buffer .= "\n";
            continue;
        }
        if ($quote === null && $char === '#') {
            while ($i < $length && $sql[$i] !== "\n") { $i++; }
            $buffer .= "\n";
            continue;
        }
        if ($quote === null && $char === '/' && $next === '*') {
            $i += 2;
            while ($i < $length - 1 && !($sql[$i] === '*' && $sql[$i + 1] === '/')) { $i++; }
            $i++;
            $buffer .= ' ';
            continue;
        }

        if ($quote !== null) {
            $buffer .= $char;
            if ($escaped) { $escaped = false; continue; }
            if ($char === '\\') { $escaped = true; continue; }
            if ($char === $quote) {
                if ($next === $quote) { $buffer .= $next; $i++; continue; }
                $quote = null;
            }
            continue;
        }
        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            $buffer .= $char;
            continue;
        }
        if ($char === ';') {
            $statement = trim($buffer);
            if ($statement !== '') { $statements[] = $statement; }
            $buffer = '';
            continue;
        }
        $buffer .= $char;
    }
    $statement = trim($buffer);
    if ($statement !== '') { $statements[] = $statement; }
    return $statements;
};
$execFile = static function (PDO $pdo, string $file) use ($splitSqlStatements): void {
    $sql = file_get_contents($file);
    if ($sql === false) { throw new RuntimeException("Datei nicht lesbar: $file"); }
    foreach ($splitSqlStatements($sql) as $index => $statement) {
        try {
            $pdo->exec($statement);
        } catch (Throwable $e) {
            $preview = preg_replace('/\\s+/', ' ', substr($statement, 0, 240));
            throw new RuntimeException(
                basename($file) . ', Anweisung ' . ($index + 1) . ' fehlgeschlagen: ' . $e->getMessage() . "\nSQL: " . $preview,
                0,
                $e
            );
        }
    }
};
$results=[];$check=function(string $name,bool $ok,string $detail='')use(&$results):void{$results[]=['test'=>$name,'status'=>$ok?'PASS':'FAIL','detail'=>$ok?'':$detail];};
$clean=$pdo($dbs['clean']);$execFile($clean,$release.'/clean_schema.sql');
$demo=$pdo($dbs['demo']);$execFile($demo,$release.'/clean_schema.sql');$execFile($demo,$release.'/demo_data.sql');
$upgrade=$pdo($dbs['upgrade']);$execFile($upgrade,$release.'/rc4_baseline.sql');
$upgrade->exec("INSERT INTO users(username,password_hash,role,active) VALUES('legacy.admin','x','admin',1)");
$upgrade->exec("CREATE TABLE legacy_payload(id INT PRIMARY KEY,label VARCHAR(50))");
$upgrade->exec("INSERT INTO legacy_payload VALUES(1,'bleibt erhalten')");
$execFile($upgrade,$release.'/upgrade_rc4_to_rc5.sql');

$signature=function(PDO $pdo):array{
 $tables=$pdo->query("SELECT TABLE_NAME,ENGINE,TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME")->fetchAll();
 $cols=$pdo->query("SELECT TABLE_NAME,COLUMN_NAME,ORDINAL_POSITION,COLUMN_DEFAULT,IS_NULLABLE,DATA_TYPE,COLUMN_TYPE,CHARACTER_MAXIMUM_LENGTH,NUMERIC_PRECISION,NUMERIC_SCALE,EXTRA,COLUMN_KEY,COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME,ORDINAL_POSITION")->fetchAll();
 $idx=$pdo->query("SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART,INDEX_TYPE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX")->fetchAll();
 return ['tables'=>$tables,'columns'=>$cols,'indexes'=>$idx];
};
$filterCore=function(array $sig):array{
 $allowed=['app_settings','users','dataform_forms','dataform_fields','dataform_relations','dataform_migrations','dataform_package_exports','dataform_package_installations','audit_logs','dataform_schema_baselines','password_history','user_backup_codes','user_trusted_devices','user_sessions','password_action_status','password_action_history'];
 foreach(['tables','columns','indexes'] as $k){$sig[$k]=array_values(array_filter($sig[$k],fn($r)=>in_array($r['TABLE_NAME'],$allowed,true)));}
 return $sig;
};
$cleanSig=$filterCore($signature($clean));$upgradeSig=$filterCore($signature($upgrade));
$check('Clean-Schema ausführbar',count($cleanSig['tables'])===16,'Tabellen='.count($cleanSig['tables']));
$check('Demo-Schema ausführbar',(int)$demo->query('SELECT COUNT(*) FROM demo_articles')->fetchColumn()===3);
$check('Drei Demo-Rollen vorhanden',(int)$demo->query("SELECT COUNT(DISTINCT role) FROM users WHERE active=1")->fetchColumn()===3);
$requiredAuthColumns=['security_level','force_2fa','failed_login_attempts','locked_until','last_failed_login_at','password_changed_at','password_expires_at','force_password_change','totp_enabled','totp_secret','last_login_at','updated_at'];
$authColumns=$demo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users'")->fetchAll(PDO::FETCH_COLUMN);
$missingAuthColumns=array_values(array_diff($requiredAuthColumns,$authColumns));
$check('Browser-Authentifizierungsspalten vollständig',$missingAuthColumns===[],$missingAuthColumns===[]?'':'Fehlen: '.implode(', ',$missingAuthColumns));
$requiredAuthTables=['password_history','user_backup_codes','user_trusted_devices','user_sessions','password_action_status','password_action_history'];
$authTables=$demo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()")->fetchAll(PDO::FETCH_COLUMN);
$missingAuthTables=array_values(array_diff($requiredAuthTables,$authTables));
$check('Browser-Authentifizierungstabellen vollständig',$missingAuthTables===[],$missingAuthTables===[]?'':'Fehlen: '.implode(', ',$missingAuthTables));
$check('Upgrade erhält Nutzdaten',(string)$upgrade->query('SELECT label FROM legacy_payload WHERE id=1')->fetchColumn()==='bleibt erhalten');
$check('Upgrade erhält Benutzer',(int)$upgrade->query("SELECT COUNT(*) FROM users WHERE username='legacy.admin'")->fetchColumn()===1);
$schemaIdentical = $cleanSig === $upgradeSig;
if (!$schemaIdentical) {
    $diff = [
        'only_clean' => [],
        'only_upgrade' => [],
    ];
    foreach (['tables','columns','indexes'] as $section) {
        $cleanRows = array_map(static fn(array $row): string => json_encode($row, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), $cleanSig[$section]);
        $upgradeRows = array_map(static fn(array $row): string => json_encode($row, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), $upgradeSig[$section]);
        $diff['only_clean'][$section] = array_values(array_diff($cleanRows, $upgradeRows));
        $diff['only_upgrade'][$section] = array_values(array_diff($upgradeRows, $cleanRows));
    }
    file_put_contents(__DIR__ . '/SCHEMA_DIFF.json', json_encode($diff, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
} else {
    @unlink(__DIR__ . '/SCHEMA_DIFF.json');
}
$check('Clean- und Upgrade-Schema identisch',$schemaIdentical,$schemaIdentical?'':'Schema-Signaturen weichen ab; Details: tests/database_acceptance/SCHEMA_DIFF.json');

# Vollständiger Rückwärts-/Vorwärtslauf.
$execFile($upgrade,$release.'/rollback_rc5_to_rc4.sql');
$rollbackSig=$signature($upgrade);
$rc4db=$prefix.'_rc4ref';$server->exec("DROP DATABASE IF EXISTS `$rc4db`");$server->exec("CREATE DATABASE `$rc4db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$rc4pdo=$pdo($rc4db);$execFile($rc4pdo,$release.'/rc4_baseline.sql');
$filterRc4=function(array $sig):array{$allowed=['app_settings','users','dataform_forms','dataform_fields','dataform_relations','dataform_migrations','dataform_package_exports','dataform_package_installations'];foreach(['tables','columns','indexes'] as $k){$sig[$k]=array_values(array_filter($sig[$k],fn($r)=>in_array($r['TABLE_NAME'],$allowed,true)));}return $sig;};
$check('Rollback stellt RC.4-Kernschema wieder her',$filterRc4($rollbackSig)===$filterRc4($signature($rc4pdo)),'RC.4-Signatur weicht ab');
$check('Rollback erhält Nutzdaten',(string)$upgrade->query('SELECT label FROM legacy_payload WHERE id=1')->fetchColumn()==='bleibt erhalten');
$execFile($upgrade,$release.'/upgrade_rc4_to_rc5.sql');
$check('Erneutes Upgrade nach Rollback erfolgreich',$filterCore($signature($upgrade))===$cleanSig);

} catch (Throwable $e) {
    fwrite(STDERR, "[FEHLER] Datenbankabnahme abgebrochen: " . $e->getMessage() . PHP_EOL);
    file_put_contents(__DIR__ . '/LAST_ERROR.txt', date(DATE_ATOM) . PHP_EOL . $e->__toString() . PHP_EOL);
    exit(1);
}
$passed=count(array_filter($results,fn($r)=>$r['status']==='PASS'));$failed=count($results)-$passed;
$out=['executed_at'=>date(DATE_ATOM),'php_version'=>PHP_VERSION,'mariadb_version'=>$server->query('SELECT VERSION()')->fetchColumn(),'databases'=>$dbs,'passed'=>$passed,'failed'=>$failed,'results'=>$results];
file_put_contents(__DIR__.'/results.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
$md="# Phase 19 – Datenbankabnahme\n\n- Bestanden: **$passed**\n- Fehlgeschlagen: **$failed**\n- MariaDB: `{$out['mariadb_version']}`\n\n| Status | Prüfung | Detail |\n|---|---|---|\n";
foreach($results as $r){$d=str_replace('|','\\|',$r['detail']);$md.="| {$r['status']} | {$r['test']} | $d |\n";echo "[{$r['status']}] {$r['test']}".($d!==''?": $d":'').PHP_EOL;}
file_put_contents(__DIR__.'/RESULTS.md',$md);
exit($failed===0?0:1);
