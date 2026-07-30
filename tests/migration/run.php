<?php
declare(strict_types=1);
use EasyDidak\Modules\DataForm\FormManager;
use EasyDidak\Modules\DataForm\PackageManager;
use EasyDidak\Modules\DataForm\TableManager;

$root=dirname(__DIR__,2);
$host=getenv('EASYDIDAK_TEST_HOST') ?: '127.0.0.1';
$port=(int)(getenv('EASYDIDAK_TEST_PORT') ?: 3306);
$user=getenv('EASYDIDAK_TEST_USER') ?: 'root';
$pass=getenv('EASYDIDAK_TEST_PASSWORD') ?: '';
$db=getenv('EASYDIDAK_TEST_DATABASE') ?: 'easy_didak_migration_test';
if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/',$db)){fwrite(STDERR,"Ungültiger Datenbankname\n");exit(2);}
$opt=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
$server=new PDO("mysql:host=$host;port=$port;charset=utf8mb4",$user,$pass,$opt);
$server->exec("DROP DATABASE IF EXISTS `$db`");
$server->exec("CREATE DATABASE `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo=new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4",$user,$pass,$opt);
$pdo->exec(file_get_contents(__DIR__.'/phase10_baseline.sql'));
require $root.'/autoload.php';

$results=[];
$check=function(string $name,bool $ok,string $detail='')use(&$results):void{$results[]=['test'=>$name,'status'=>$ok?'PASS':'FAIL','detail'=>$ok?'':$detail];};
$count=fn(string $sql)=>(int)$pdo->query($sql)->fetchColumn();
$before=['courses'=>$count('SELECT COUNT(*) FROM courses'),'fields'=>$count('SELECT COUNT(*) FROM dataform_fields'),'relations'=>$count('SELECT COUNT(*) FROM dataform_relations'),'nm'=>$count('SELECT COUNT(*) FROM course_student')];

new FormManager($pdo);
new FormManager($pdo);

$formCols=['form_title','submit_label','success_message','records_per_page','css_class','show_description','allow_create','allow_update','allow_delete'];
$fieldCols=['dependency_parent_field','dependency_filter_column'];
$columnExists=function(string $table,string $column)use($pdo):bool{$s=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");$s->execute([$table,$column]);return (int)$s->fetchColumn()===1;};
foreach($formCols as $c)$check("Spalte dataform_forms.$c",$columnExists('dataform_forms',$c));
foreach($fieldCols as $c)$check("Spalte dataform_fields.$c",$columnExists('dataform_fields',$c));

$check('Kurse erhalten',$count('SELECT COUNT(*) FROM courses')===$before['courses']);
$check('Felder erhalten',$count('SELECT COUNT(*) FROM dataform_fields')===$before['fields']);
$check('Relationen erhalten',$count('SELECT COUNT(*) FROM dataform_relations')===$before['relations']);
$check('n:m-Zuordnungen erhalten',$count('SELECT COUNT(*) FROM course_student')===$before['nm']);

$pdo->exec("UPDATE dataform_fields SET dependency_parent_field='country_code',dependency_filter_column='country_code' WHERE form_id=1 AND column_name='region_id'");
$check('Abhängiges Auswahlfeld speicherbar',(string)$pdo->query("SELECT dependency_filter_column FROM dataform_fields WHERE form_id=1 AND column_name='region_id'")->fetchColumn()==='country_code');

$pdo->exec("UPDATE dataform_forms SET form_title='Kurse verwalten',submit_label='Kurs speichern',records_per_page=25,allow_delete=0 WHERE id=1");
$check('DataForm-Eigenschaften speicherbar',(string)$pdo->query("SELECT form_title FROM dataform_forms WHERE id=1")->fetchColumn()==='Kurse verwalten');

$pkg=(new PackageManager($pdo))->build(1,['install_table'=>true]);
$check('Paketmanager erzeugt PHP-Datei',str_ends_with($pkg['filename'],'.php') && str_contains($pkg['content'],'EASYDIDAK_PACKAGE_PAYLOAD'));

$r=(new TableManager($pdo))->rename('courses','learning_courses');
$check('Tabelle umbenannt',$count("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='learning_courses'")===1);
$check('DataForm nachgeführt',(string)$pdo->query("SELECT table_name FROM dataform_forms WHERE id=1")->fetchColumn()==='learning_courses');
$check('Relationen nachgeführt',$count("SELECT COUNT(*) FROM dataform_relations WHERE source_table='learning_courses'")===2);
$check('Nutzdaten nach Umbenennung erhalten',$count('SELECT COUNT(*) FROM learning_courses')===$before['courses']);

$colsBefore=$count("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN('dataform_forms','dataform_fields')");
new FormManager($pdo); new FormManager($pdo);
$colsAfter=$count("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN('dataform_forms','dataform_fields')");
$check('Migration idempotent',$colsBefore===$colsAfter,"vorher=$colsBefore, nachher=$colsAfter");

$passed=count(array_filter($results,fn($r)=>$r['status']==='PASS'));
$failed=count($results)-$passed;
file_put_contents(__DIR__.'/results.json',json_encode(['database'=>$db,'executed_at'=>date(DATE_ATOM),'php_version'=>PHP_VERSION,'passed'=>$passed,'failed'=>$failed,'results'=>$results],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$md="# Migrationstest Phase 10 bis 12.3 – Ergebnis\n\n- Bestanden: **$passed**\n- Fehlgeschlagen: **$failed**\n- Datenbank: `$db`\n\n| Status | Prüfung | Detail |\n|---|---|---|\n";
foreach($results as $x){$d=str_replace('|','\\|',$x['detail']);$md.="| {$x['status']} | {$x['test']} | $d |\n";echo "[{$x['status']}] {$x['test']}".($d!==''?": $d":'').PHP_EOL;}
file_put_contents(__DIR__.'/RESULTS.md',$md);
exit($failed===0?0:1);
