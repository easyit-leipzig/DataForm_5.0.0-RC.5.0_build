<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$release = $root . '/database/releases/phase19';
$host = getenv('EASYDIDAK_TEST_HOST') ?: '127.0.0.1';
$port = (int)(getenv('EASYDIDAK_TEST_PORT') ?: 3306);
$user = getenv('EASYDIDAK_TEST_USER') ?: 'root';
$pass = getenv('EASYDIDAK_TEST_PASSWORD') ?: '';
$prefix = getenv('EASYDIDAK_TEST_PREFIX') ?: 'easy_didak_p19';
if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,40}$/', $prefix)) { fwrite(STDERR, "Ungültiges Präfix\n"); exit(2); }
$opt=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
try { $server=new PDO("mysql:host=$host;port=$port;charset=utf8mb4",$user,$pass,$opt); }
catch(Throwable $e){ fwrite(STDERR,"Keine MariaDB-Verbindung: {$e->getMessage()}\n"); exit(3); }
$dbs=['clean'=>$prefix.'_clean','demo'=>$prefix.'_demo','upgrade'=>$prefix.'_upgrade'];
foreach($dbs as $db){$server->exec("DROP DATABASE IF EXISTS `$db`");$server->exec("CREATE DATABASE `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");}
$pdo=function(string $db)use($host,$port,$user,$pass,$opt):PDO{return new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4",$user,$pass,$opt);};
$execFile=function(PDO $pdo,string $file):void{$sql=file_get_contents($file);if($sql===false)throw new RuntimeException("Datei nicht lesbar: $file");$pdo->exec($sql);};
$results=[];$check=function(string $name,bool $ok,string $detail='')use(&$results):void{$results[]=['test'=>$name,'status'=>$ok?'PASS':'FAIL','detail'=>$ok?'':$detail];};
$clean=$pdo($dbs['clean']);$execFile($clean,$release.'/clean_schema.sql');
$demo=$pdo($dbs['demo']);$execFile($demo,$release.'/clean_schema.sql');$execFile($demo,$release.'/demo_data.sql');
$upgrade=$pdo($dbs['upgrade']);$execFile($upgrade,$release.'/rc4_baseline.sql');
$upgrade->exec("INSERT INTO users(username,password_hash,role,active) VALUES('legacy.admin','x','admin',1)");
$upgrade->exec("CREATE TABLE legacy_payload(id INT PRIMARY KEY,label VARCHAR(50)); INSERT INTO legacy_payload VALUES(1,'bleibt erhalten')");
$execFile($upgrade,$release.'/upgrade_rc4_to_rc5.sql');

$signature=function(PDO $pdo):array{
 $tables=$pdo->query("SELECT TABLE_NAME,ENGINE,TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME")->fetchAll();
 $cols=$pdo->query("SELECT TABLE_NAME,COLUMN_NAME,ORDINAL_POSITION,COLUMN_DEFAULT,IS_NULLABLE,DATA_TYPE,COLUMN_TYPE,CHARACTER_MAXIMUM_LENGTH,NUMERIC_PRECISION,NUMERIC_SCALE,EXTRA,COLUMN_KEY,COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME,ORDINAL_POSITION")->fetchAll();
 $idx=$pdo->query("SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART,INDEX_TYPE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX")->fetchAll();
 return ['tables'=>$tables,'columns'=>$cols,'indexes'=>$idx];
};
$filterCore=function(array $sig):array{
 $allowed=['app_settings','users','dataform_forms','dataform_fields','dataform_relations','dataform_migrations','dataform_package_exports','dataform_package_installations','audit_logs','dataform_schema_baselines'];
 foreach(['tables','columns','indexes'] as $k){$sig[$k]=array_values(array_filter($sig[$k],fn($r)=>in_array($r['TABLE_NAME'],$allowed,true)));}
 return $sig;
};
$cleanSig=$filterCore($signature($clean));$upgradeSig=$filterCore($signature($upgrade));
$check('Clean-Schema ausführbar',count($cleanSig['tables'])===10,'Tabellen='.count($cleanSig['tables']));
$check('Demo-Schema ausführbar',(int)$demo->query('SELECT COUNT(*) FROM demo_articles')->fetchColumn()===3);
$check('Drei Demo-Rollen vorhanden',(int)$demo->query("SELECT COUNT(DISTINCT role) FROM users WHERE active=1")->fetchColumn()===3);
$check('Upgrade erhält Nutzdaten',(string)$upgrade->query('SELECT label FROM legacy_payload WHERE id=1')->fetchColumn()==='bleibt erhalten');
$check('Upgrade erhält Benutzer',(int)$upgrade->query("SELECT COUNT(*) FROM users WHERE username='legacy.admin'")->fetchColumn()===1);
$check('Clean- und Upgrade-Schema identisch',$cleanSig===$upgradeSig,'Schema-Signaturen weichen ab');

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

$passed=count(array_filter($results,fn($r)=>$r['status']==='PASS'));$failed=count($results)-$passed;
$out=['executed_at'=>date(DATE_ATOM),'php_version'=>PHP_VERSION,'mariadb_version'=>$server->query('SELECT VERSION()')->fetchColumn(),'databases'=>$dbs,'passed'=>$passed,'failed'=>$failed,'results'=>$results];
file_put_contents(__DIR__.'/results.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
$md="# Phase 19 – Datenbankabnahme\n\n- Bestanden: **$passed**\n- Fehlgeschlagen: **$failed**\n- MariaDB: `{$out['mariadb_version']}`\n\n| Status | Prüfung | Detail |\n|---|---|---|\n";
foreach($results as $r){$d=str_replace('|','\\|',$r['detail']);$md.="| {$r['status']} | {$r['test']} | $d |\n";echo "[{$r['status']}] {$r['test']}".($d!==''?": $d":'').PHP_EOL;}
file_put_contents(__DIR__.'/RESULTS.md',$md);
exit($failed===0?0:1);
