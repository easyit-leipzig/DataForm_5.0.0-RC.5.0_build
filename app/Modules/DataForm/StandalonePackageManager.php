<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use PDO;
use RuntimeException;

final class StandalonePackageManager
{
    public function __construct(private PDO $pdo) {}

    /** @return array{filename:string,content:string} */
    public function build(int $formId, array $options = []): array
    {
        $form = $this->fetchOne("SELECT * FROM dataform_forms WHERE id = ?", [$formId]);
        $fields = $this->fetchAll(
            "SELECT * FROM dataform_fields WHERE form_id = ? ORDER BY sort_order,id",
            [$formId]
        );
        $table = $this->identifier((string)$form['table_name']);
        $create = $this->pdo->query("SHOW CREATE TABLE `{$table}`")->fetch();
        if (!is_array($create)) {
            throw new RuntimeException('Tabellenschema konnte nicht gelesen werden.');
        }

        $relations = [];
        foreach ($fields as $field) {
            $rt = trim((string)($field['relation_table'] ?? ''));
            if ($rt !== '') {
                $relations[$rt] = [
                    'table' => $this->identifier($rt),
                    'value' => $this->identifier((string)($field['relation_value_column'] ?? 'id')),
                    'label' => $this->identifier((string)($field['relation_label_column'] ?? 'id')),
                ];
            }
        }

        $resolver = new PackageDependencyResolver($this->pdo);
        $dependencies = $resolver->resolve(
            $formId,
            (int)($options['dependency_depth'] ?? 5),
            !empty($options['include_dependency_data']),
            (int)($options['dependency_row_limit'] ?? 500)
        );

        $manifest = [
            'format' => 'easyDidak-standalone-dataform',
            'version' => '1.1',
            'generator' => 'RC.4.19.0',
            'created_at' => gmdate('c'),
            'slug' => $this->slug((string)$form['name']),
            'form' => $this->clean($form, ['id','created_at','updated_at']),
            'fields' => array_map(fn(array $r): array => $this->clean($r, ['id','form_id']), $fields),
            'table' => ['name'=>$table, 'create_sql'=>(string)(array_values($create)[1] ?? '')],
            'relations' => array_values($relations),
            'dependencies' => $dependencies,
            'options' => [
                'include_seed_data' => !empty($options['include_seed_data']),
                'include_relation_data' => !empty($options['include_relation_data']),
                'include_dependency_data' => !empty($options['include_dependency_data']),
                'dependency_depth' => (int)($options['dependency_depth'] ?? 5),
                'dependency_row_limit' => (int)($options['dependency_row_limit'] ?? 500),
            ],
        ];

        if (!empty($options['include_seed_data'])) {
            $manifest['seed_data'] = $this->pdo
                ->query("SELECT * FROM `{$table}` LIMIT 500")->fetchAll();
        }
        if (!empty($options['include_relation_data'])) {
            $manifest['relation_data'] = [];
            foreach ($relations as $rel) {
                $manifest['relation_data'][$rel['table']] = $this->pdo
                    ->query("SELECT * FROM `{$rel['table']}` LIMIT 500")->fetchAll();
                $show = $this->pdo->query("SHOW CREATE TABLE `{$rel['table']}`")->fetch();
                $manifest['relation_schema'][$rel['table']] =
                    is_array($show) ? (string)(array_values($show)[1] ?? '') : '';
            }
        }

        $envelope = PackageManifest::finalize($manifest, 'standalone');
        $payload = base64_encode(gzencode(json_encode(
            $envelope,
            JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR
        ), 9));

        return [
            'filename' => $manifest['slug'] . '_standalone.php',
            'content' => str_replace('__PAYLOAD__', $payload, $this->installerTemplate()),
            'manifest' => $envelope,
        ];
    }

    private function installerTemplate(): string
    {
        return <<<'PHP'
<?php
declare(strict_types=1);
const EASYDIDAK_STANDALONE_PAYLOAD='__PAYLOAD__';

function manifest(): array {
    $raw=base64_decode(EASYDIDAK_STANDALONE_PAYLOAD,true);
    $json=$raw===false?false:gzdecode($raw);
    if($json===false) throw new RuntimeException('Paket beschädigt.');
    $envelope=json_decode($json,true,512,JSON_THROW_ON_ERROR);
    if(!is_array($envelope)
      ||($envelope['manifest']['schema']??'')!=='easyDidak.package-manifest'
      ||($envelope['manifest']['schema_version']??'')!=='2.0'
      ||($envelope['manifest']['package_type']??'')!=='standalone'
      ||!is_array($envelope['payload']??null)
      ||!is_array($envelope['integrity']??null)) {
        throw new RuntimeException('Paketmanifest ungültig oder inkompatibel.');
    }
    $canonical=function(mixed $v)use(&$canonical):mixed{
      if(!is_array($v))return $v;
      if(array_is_list($v))return array_map($canonical,$v);
      ksort($v,SORT_STRING);foreach($v as $k=>$x)$v[$k]=$canonical($x);return $v;
    };
    $encode=fn(array $v):string=>json_encode($canonical($v),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION|JSON_THROW_ON_ERROR);
    if(!hash_equals((string)($envelope['integrity']['payload_sha256']??''),hash('sha256',$encode($envelope['payload'])))
      ||!hash_equals((string)($envelope['integrity']['manifest_sha256']??''),hash('sha256',$encode($envelope['manifest'])))){
        throw new RuntimeException('Integritätsprüfung fehlgeschlagen. Paket verändert oder beschädigt.');
    }
    $req=$envelope['manifest']['requirements']??[];
    if(version_compare(PHP_VERSION,(string)($req['php']['min']??'8.2.0'),'<'))throw new RuntimeException('PHP-Version zu alt.');
    foreach(($req['php']['extensions']??[]) as $ext)if(!extension_loaded((string)$ext))throw new RuntimeException('PHP-Erweiterung fehlt: '.$ext);
    $m=$envelope['payload'];
    if(($m['format']??'')!=='easyDidak-standalone-dataform')throw new RuntimeException('Inneres Paketformat ungültig.');
    $m['_package_manifest']=$envelope['manifest'];$m['_package_integrity']=$envelope['integrity'];
    return $m;
}
function safeName(string $v): string {
    if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/',$v)) throw new RuntimeException('Ungültiger Bezeichner.');
    return $v;
}
function writeFileSafe(string $root,string $relative,string $content): void {
    $path=$root.DIRECTORY_SEPARATOR.str_replace(['..','\\'],['','/'],$relative);
    $dir=dirname($path);
    if(!is_dir($dir) && !mkdir($dir,0775,true) && !is_dir($dir)) throw new RuntimeException('Verzeichnis konnte nicht erstellt werden.');
    if(file_put_contents($path,$content)===false) throw new RuntimeException('Datei konnte nicht geschrieben werden: '.$relative);
}
function appTemplate(array $m): string {
    $encoded=base64_encode(json_encode($m,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
    return str_replace('__MANIFEST__',$encoded,<<<'APP'
<?php
declare(strict_types=1);
session_start();
$config=require __DIR__.'/config.php';
$m=json_decode(base64_decode('__MANIFEST__'),true,512,JSON_THROW_ON_ERROR);
$pdo=new PDO("mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4",$config['username'],$config['password'],[
PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$table=$m['table']['name']; $form=$m['form']; $fields=$m['fields'];
$idField='id';
foreach($fields as $f){if(($f['column_name']??'')==='id'){$idField='id';break;}}
$csrf=$_SESSION['_csrf']??=bin2hex(random_bytes(32));
$editable=array_values(array_filter($fields,fn($f)=>(int)($f['is_visible']??1)===1 && (int)($f['is_readonly']??0)===0 && ($f['widget_type']??'')!=='many_to_many'));
$action=$_POST['action']??'';
$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($csrf,(string)($_POST['_csrf']??''))) die('CSRF-Prüfung fehlgeschlagen.');
 if($action==='save' && !empty($form['allow_create'])){
   $cols=[];$vals=[];$params=[];
   foreach($editable as $f){$c=$f['column_name'];$cols[]="`$c`";$vals[]='?';$params[]=$_POST[$c]??null;}
   $pdo->prepare("INSERT INTO `$table`(".implode(',',$cols).") VALUES(".implode(',',$vals).")")->execute($params);
   $message=$form['success_message']?:'Datensatz gespeichert.';
 }
 if($action==='update' && !empty($form['allow_update'])){
   $id=(int)($_POST[$idField]??0);$sets=[];$params=[];
   foreach($editable as $f){$c=$f['column_name'];$sets[]="`$c`=?";$params[]=$_POST[$c]??null;}
   $params[]=$id;$pdo->prepare("UPDATE `$table` SET ".implode(',',$sets)." WHERE `$idField`=?")->execute($params);
   $message='Datensatz aktualisiert.';
 }
 if($action==='delete' && !empty($form['allow_delete'])){
   $pdo->prepare("DELETE FROM `$table` WHERE `$idField`=?")->execute([(int)($_POST[$idField]??0)]);
   $message='Datensatz gelöscht.';
 }
}
$editId=(int)($_GET['edit']??0);$edit=null;
if($editId){$s=$pdo->prepare("SELECT * FROM `$table` WHERE `$idField`=?");$s->execute([$editId]);$edit=$s->fetch();}
$rows=$pdo->query("SELECT * FROM `$table` ORDER BY `$idField` DESC LIMIT ".max(5,min(200,(int)($form['records_per_page']??20))))->fetchAll();
function h(mixed $v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function options(PDO $pdo,array $f,mixed $current):string{
 $t=$f['relation_table']??'';$v=$f['relation_value_column']??'id';$l=$f['relation_label_column']??$v;
 if(!$t)return '';
 $out='<option value="">'.h($f['empty_option_label']??'Bitte wählen').'</option>';
 foreach($pdo->query("SELECT `$v`,`$l` FROM `$t` ORDER BY `$l`")->fetchAll() as $r){
  $sel=(string)$r[$v]===(string)$current?' selected':'';
  $out.='<option value="'.h($r[$v]).'"'.$sel.'>'.h($r[$l]).'</option>';
 } return $out;
}
?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($form['form_title']?:$form['name'])?></title><link rel="stylesheet" href="assets/app.css"></head><body><main>
<h1><?=h($form['form_title']?:$form['name'])?></h1>
<?php if(!empty($form['show_description'])&&!empty($form['description'])):?><p><?=h($form['description'])?></p><?php endif;?>
<?php if($message):?><div class="ok"><?=h($message)?></div><?php endif;?>
<?php if(!empty($form['allow_create'])||($edit&&!empty($form['allow_update']))):?>
<form method="post" class="card">
<input type="hidden" name="_csrf" value="<?=h($csrf)?>">
<input type="hidden" name="action" value="<?=$edit?'update':'save'?>">
<?php if($edit):?><input type="hidden" name="<?=$idField?>" value="<?=h($edit[$idField])?>"><?php endif;?>
<?php foreach($editable as $f):$c=$f['column_name'];$val=$edit[$c]??'';?>
<label><?=h($f['label'])?>
<?php if(($f['widget_type']??'')==='textarea'):?><textarea name="<?=h($c)?>" <?=!empty($f['is_required'])?'required':''?>><?=h($val)?></textarea>
<?php elseif(($f['widget_type']??'')==='select'&&!empty($f['relation_table'])):?><select name="<?=h($c)?>" <?=!empty($f['is_required'])?'required':''?>><?=options($pdo,$f,$val)?></select>
<?php else:?><input name="<?=h($c)?>" value="<?=h($val)?>" placeholder="<?=h($f['placeholder']??'')?>" <?=!empty($f['is_required'])?'required':''?>>
<?php endif;?>
<?php if(!empty($f['help_text'])):?><small><?=h($f['help_text'])?></small><?php endif;?>
</label><?php endforeach;?>
<button type="submit"><?=h($edit?'Änderungen speichern':($form['submit_label']?:'Speichern'))?></button>
<?php if($edit):?><a href="index.php">Abbrechen</a><?php endif;?>
</form><?php endif;?>
<div class="card"><h2>Datensätze</h2><div class="table"><table><thead><tr>
<?php foreach($fields as $f)if(!empty($f['is_visible'])):?><th><?=h($f['label'])?></th><?php endif;?><th>Aktionen</th></tr></thead><tbody>
<?php foreach($rows as $row):?><tr><?php foreach($fields as $f)if(!empty($f['is_visible'])):?><td><?=h($row[$f['column_name']]??'')?></td><?php endif;?><td>
<?php if(!empty($form['allow_update'])):?><a href="?edit=<?=h($row[$idField])?>">Bearbeiten</a><?php endif;?>
<?php if(!empty($form['allow_delete'])):?><form method="post" class="inline" onsubmit="return confirm('Datensatz wirklich löschen?')"><input type="hidden" name="_csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="<?=$idField?>" value="<?=h($row[$idField])?>"><button>Löschen</button></form><?php endif;?>
</td></tr><?php endforeach;?></tbody></table></div></div>
</main></body></html>
APP);
}
function cssTemplate(): string {return <<<'CSS'
body{font-family:Arial,sans-serif;background:#f4f5f7;color:#202124;margin:0}main{max-width:1100px;margin:35px auto;padding:0 18px}.card,.ok{background:white;border:1px solid #d8dce2;border-radius:8px;padding:20px;margin:18px 0}.ok{background:#eef9f0;border-color:#4b8b59}label{display:block;font-weight:600;margin:14px 0}input,select,textarea{display:block;width:100%;box-sizing:border-box;padding:9px;margin-top:5px}textarea{min-height:110px}button{padding:9px 14px;cursor:pointer}.table{overflow:auto}table{border-collapse:collapse;width:100%}th,td{border-bottom:1px solid #ddd;text-align:left;padding:9px}.inline{display:inline}small{display:block;font-weight:400;margin-top:4px}
CSS;}
$m=manifest();$error=null;$result=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(($_POST['confirmation']??'')!=='INSTALLIEREN')throw new RuntimeException('Bestätigung fehlt.');
  $slug=preg_replace('/[^a-z0-9_]+/','_',strtolower($m['slug']));$root=__DIR__.'/'.$slug;
  if(is_dir($root)&&empty($_POST['overwrite']))throw new RuntimeException('Zielverzeichnis existiert bereits.');
  if(!is_dir($root)&&!mkdir($root,0775,true))throw new RuntimeException('Zielverzeichnis konnte nicht erstellt werden.');
  $cfg=['host'=>trim($_POST['db_host']??'127.0.0.1'),'port'=>(int)($_POST['db_port']??3306),'database'=>trim($_POST['db_name']??''),'username'=>trim($_POST['db_user']??'root'),'password'=>(string)($_POST['db_password']??'')];
  if($cfg['database']==='')throw new RuntimeException('Datenbank fehlt.');
  $pdo=new PDO("mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['database']};charset=utf8mb4",$cfg['username'],$cfg['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
  $serverVersion=(string)$pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
  $isMariaDb=stripos($serverVersion,'mariadb')!==false;
  preg_match('/[0-9]+(?:\.[0-9]+){1,2}/',$serverVersion,$vm);$numericVersion=$vm[0]??'0.0.0';
  $dbReq=$m['_package_manifest']['requirements']['database']??[];
  $dbMin=$isMariaDb?(string)($dbReq['mariadb_min']??'10.4.0'):(string)($dbReq['mysql_min']??'8.0.0');
  if(version_compare($numericVersion,$dbMin,'<'))throw new RuntimeException('Datenbankversion '.$serverVersion.' ist zu alt. Mindestversion: '.$dbMin);
  $table=safeName($m['table']['name']);
  $s=$pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
  foreach(($m['dependencies']['tables']??[]) as $dep){
    $name=safeName((string)$dep['name']);$schema=(string)($dep['create_sql']??'');
    $s->execute([$name]);
    if((int)$s->fetchColumn()===0&&$schema!=='')$pdo->exec($schema);
  }
  $s->execute([$table]);
  if((int)$s->fetchColumn()===0)$pdo->exec($m['table']['create_sql']);
  foreach(($m['relation_schema']??[]) as $name=>$schema){$name=safeName($name);$s->execute([$name]);if((int)$s->fetchColumn()===0&&$schema)$pdo->exec($schema);}
  foreach(($m['dependencies']['tables']??[]) as $dep){
    $name=safeName((string)$dep['name']);
    if($name===$table)continue;
    foreach(($dep['data']??[]) as $row){
      if(!$row)continue;$cols=array_keys($row);
      $q=implode(',',array_map(fn($c)=>"`".safeName($c)."`",$cols));
      $p=implode(',',array_fill(0,count($cols),'?'));
      try{$pdo->prepare("INSERT INTO `$name`($q) VALUES($p)")->execute(array_values($row));}catch(Throwable){}
    }
  }
  foreach(($m['seed_data']??[]) as $row){$cols=array_keys($row);$q=implode(',',array_map(fn($c)=>"`".safeName($c)."`",$cols));$p=implode(',',array_fill(0,count($cols),'?'));$pdo->prepare("INSERT INTO `$table`($q) VALUES($p)")->execute(array_values($row));}
  foreach(($m['relation_data']??[]) as $name=>$rows){$name=safeName($name);foreach($rows as $row){$cols=array_keys($row);$q=implode(',',array_map(fn($c)=>"`".safeName($c)."`",$cols));$p=implode(',',array_fill(0,count($cols),'?'));$pdo->prepare("INSERT INTO `$name`($q) VALUES($p)")->execute(array_values($row));}}
  writeFileSafe($root,'config.php',"<?php\nreturn ".var_export($cfg,true).";\n");
  writeFileSafe($root,'index.php',appTemplate($m));
  writeFileSafe($root,'assets/app.css',cssTemplate());
  writeFileSafe($root,'README.txt',"easyDidak Standalone DataForm\nStart: index.php\nInstaller nach erfolgreicher Installation löschen.\n");
  $result=$slug.'/index.php';
 }catch(Throwable $e){$error=$e->getMessage();}
}
?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Standalone-DataForm installieren</title>
<style>body{font-family:Arial;background:#f3f4f6;margin:0}main{max-width:800px;margin:40px auto;padding:20px}.card{background:white;padding:22px;margin:18px 0;border:1px solid #ddd;border-radius:8px}label{display:block;margin:12px 0;font-weight:bold}input{display:block;width:100%;padding:9px;box-sizing:border-box}.ok{background:#eef9f0}.error{background:#fff0f0}button{padding:10px 16px}</style></head><body><main>
<h1>easyDidak Standalone-DataForm</h1><div class="card"><strong><?=htmlspecialchars($m['form']['name'])?></strong><p>Das Paket installiert eine eigenständige CRUD-Anwendung mit Runtime und Assets.</p></div>
<?php if($result):?><div class="card ok"><h2>Installation erfolgreich</h2><p><a href="<?=htmlspecialchars($result)?>">Standalone-DataForm öffnen</a></p><p>Diese Installationsdatei jetzt löschen.</p></div>
<?php else:?><?php if($error):?><div class="card error"><?=htmlspecialchars($error)?></div><?php endif;?>
<form method="post" class="card"><label>Host<input name="db_host" value="127.0.0.1"></label><label>Port<input name="db_port" value="3306"></label><label>Datenbank<input name="db_name" required></label><label>Benutzer<input name="db_user" value="root"></label><label>Passwort<input type="password" name="db_password"></label><label><input type="checkbox" name="overwrite" value="1" style="display:inline;width:auto"> vorhandenes Zielverzeichnis überschreiben</label><label>Zur Bestätigung INSTALLIEREN eingeben<input name="confirmation" required></label><button>Standalone-Paket installieren</button></form><?php endif;?>
</main></body></html>
PHP;
    }

    private function fetchOne(string $sql, array $params): array
    {
        $s=$this->pdo->prepare($sql);$s->execute($params);$r=$s->fetch();
        if(!is_array($r))throw new RuntimeException('DataForm nicht gefunden.');
        return $r;
    }
    private function fetchAll(string $sql,array $params): array
    {
        $s=$this->pdo->prepare($sql);$s->execute($params);return $s->fetchAll();
    }
    private function clean(array $r,array $keys):array{foreach($keys as $k)unset($r[$k]);return $r;}
    private function slug(string $v):string{$v=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$v)?:$v;$v=strtolower(preg_replace('/[^A-Za-z0-9]+/','_',$v)??'');return trim($v,'_')?:'dataform';}
    private function identifier(string $v):string{if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/',$v))throw new RuntimeException('Ungültiger SQL-Bezeichner.');return $v;}
}
