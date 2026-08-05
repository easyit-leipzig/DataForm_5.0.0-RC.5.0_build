<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');
$checks=[];
$add=function(string $name,bool $ok,string $detail='') use (&$checks):void{$checks[]=['name'=>$name,'status'=>$ok?'PASS':'FAIL','detail'=>$detail];};
$templates=['.env.example','.env.development.example','.env.target.example'];
$forbiddenKeyPatterns=['/^APP_KEY$/','/(?:^|_)DB_PASSWORD$/','/(?:^|_)MAIL_PASSWORD$/','/(?:^|_)API_KEY$/','/(?:^|_)SECRET$/','/(?:^|_)TOKEN$/','/(?:^|_)PRIVATE_KEY$/'];
foreach($templates as $file){
 $path=$root.'/'.$file;
 $add("Vorlage vorhanden: {$file}",is_file($path));
 if(!is_file($path)) continue;
 $content=(string)file_get_contents($path);
 $add("Keine NUL-Bytes: {$file}",strpos($content,"\0")===false);
 foreach(preg_split('/\R/',$content) as $line){
  $line=trim($line);
  if($line===''||str_starts_with($line,'#')||!str_contains($line,'=')) continue;
  [$key,$value]=array_map('trim',explode('=',$line,2));
  $upper=strtoupper($key);
  foreach($forbiddenKeyPatterns as $pattern){
   if(preg_match($pattern,$upper)===1 && $value!=='' && !preg_match('/^(change-me|changeme|example|your-|<|\$\{|null|false|0)/i',$value)){
    $add("Kein echtes Geheimnis in {$file}: {$key}",false,'Nichtleerer, nicht als Beispiel erkennbarer Wert.');
   }
  }
 }
 $add("Keine produktive Destruktivfreigabe: {$file}",!preg_match('/^EASYDIDAK_TEST_ALLOW_DESTRUCTIVE\s*=\s*YES\s*$/mi',$content));
}
$realEnv=[];
foreach(new DirectoryIterator($root) as $item){
 if($item->isFile() && preg_match('/^\.env(?:\..+)?$/',$item->getFilename()) && !str_ends_with($item->getFilename(),'.example')) $realEnv[]=$item->getFilename();
}
$add('Keine echten .env-Dateien im Paket',$realEnv===[],implode(', ',$realEnv));
$failed=count(array_filter($checks,fn($c)=>$c['status']==='FAIL'));
$result=['build'=>$build,'generated_at'=>date(DATE_ATOM),'checks'=>$checks,'passed'=>count($checks)-$failed,'failed'=>$failed,'environment_templates_safe'=>$failed===0];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n");
$md="# Environment template safety\n\nBuild: {$build}\n\n";
foreach($checks as $c){$md.="- [".($c['status']==='PASS'?'x':' ')."] {$c['name']}".($c['detail']!==''?" — {$c['detail']}":'')."\n";}
$md.="\nPassed: {$result['passed']}  Failed: {$failed}\n";
file_put_contents(__DIR__.'/RESULTS.md',$md);
echo json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
exit($failed===0?0:1);
