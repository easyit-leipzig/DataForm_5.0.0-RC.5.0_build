<?php
declare(strict_types=1);
$root=dirname(__DIR__,2); $v=require $root.'/config/version.php';
$f=$root.'/BUILD_PROVENANCE.json'; $d=is_file($f)?json_decode((string)file_get_contents($f),true):null;
$build=(string)($v['version']??''); $num=(int)($v['build']??0); $pred='5.0.0-RC.5.build.'.str_pad((string)($num-1),4,'0',STR_PAD_LEFT);
$checks=[]; $add=function($id,$ok,$detail='')use(&$checks){$checks[]=['id'=>$id,'status'=>$ok?'PASS':'FAIL','detail'=>$detail];};
$add('file-present',is_file($f),'BUILD_PROVENANCE.json');
$add('valid-json',is_array($d),is_array($d)?'gültig':'ungültig');
$add('schema',is_array($d)&&($d['schema']??'')==='dataform.build-provenance/v1',(string)($d['schema']??''));
$add('current-build',is_array($d)&&($d['build']??'')===$build,(string)($d['build']??''));
$add('predecessor',is_array($d)&&($d['predecessor']??'')===$pred,(string)($d['predecessor']??''));
$add('archive-name',is_array($d)&&($d['source_archive']??'')==='rc5build0020_work(3).zip',(string)($d['source_archive']??''));
$hash=(string)($d['source_archive_sha256']??'');
$add('sha256-format',preg_match('/^[a-f0-9]{64}$/',$hash)===1,$hash);
$add('sha256-known',hash_equals('5ec213e940880f77683c7f7b429dcf543141fd40a065c34794cbe709c23d11ec', $hash),$hash);
$failed=count(array_filter($checks,fn($c)=>$c['status']==='FAIL')); $out=['build'=>$build,'provenance_valid'=>$failed===0,'passed'=>count($checks)-$failed,'failed'=>$failed,'checks'=>$checks,'generated_at'=>gmdate('c')];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL);
$md="# Build-Provenienz {$build}\n\n- Gültig: **".($failed===0?'JA':'NEIN')."**\n- Bestanden: **{$out['passed']}/".count($checks)."**\n\n| Prüfung | Status | Detail |\n|---|---|---|\n"; foreach($checks as $c){$md.="| {$c['id']} | {$c['status']} | {$c['detail']} |\n";} file_put_contents(__DIR__.'/RESULTS.md',$md);
echo json_encode(['status'=>$failed===0?'passed':'failed','passed'=>$out['passed'],'failed'=>$failed]).PHP_EOL; exit($failed?1:0);
