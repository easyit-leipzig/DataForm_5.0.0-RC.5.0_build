<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');
$maxAge = 86400;
$files = [
 'tests/build_metadata/RESULTS.json',
 'tests/reproducible_build/RESULTS.json',
 'tests/distribution_artifact/RESULTS.json',
 'tests/release_inventory/RESULTS.json',
 'tests/release_notes_consistency/RESULTS.json',
 'tests/sync_evidence_chain/RESULTS.json',
 'tests/package_integrity/PACKAGE_REPORT.json',
];
$checks=[];
foreach($files as $rel){
 $path=$root.'/'.$rel; $status='PASS'; $detail='';
 if(!is_file($path)){ $status='FAIL'; $detail='Datei fehlt'; }
 else {
  $raw=file_get_contents($path); $data=is_string($raw)?json_decode($raw,true):null;
  if(!is_array($data)){ $status='FAIL'; $detail='Ungültiges JSON'; }
  else {
   $declared=(string)($data['build']??$data['version']??'');
   $mtime=filemtime($path)?:0; $age=time()-$mtime;
   if($declared!=='' && $declared!==$build){ $status='FAIL'; $detail="Fremder Build: {$declared}"; }
   elseif($age>$maxAge){ $status='FAIL'; $detail="Veraltet: {$age}s"; }
   else { $detail="aktuell, Alter {$age}s"; }
  }
 }
 $checks[]=['file'=>$rel,'status'=>$status,'detail'=>$detail];
}
$failed=count(array_filter($checks,fn($c)=>$c['status']==='FAIL'));
$out=['executed_at'=>date(DATE_ATOM),'build'=>$build,'result_freshness_valid'=>$failed===0,'passed'=>count($checks)-$failed,'failed'=>$failed,'checks'=>$checks];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
$md="# Ergebnisaktualität {$build}\n\n- Bestanden: **{$out['passed']}**\n- Fehlgeschlagen: **{$failed}**\n\n| Status | Datei | Detail |\n|---|---|---|\n";
foreach($checks as $c){$md.="| {$c['status']} | {$c['file']} | {$c['detail']} |\n";}
file_put_contents(__DIR__.'/RESULTS.md',$md);
echo $failed===0?"Ergebnisaktualität bestanden.\n":"Ergebnisaktualität fehlgeschlagen.\n";
exit($failed===0?0:1);
