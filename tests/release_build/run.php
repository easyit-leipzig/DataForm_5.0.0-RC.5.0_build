<?php
declare(strict_types=1);
$root=dirname(__DIR__,2); $results=[];
$test=static function(string $name,bool $ok,string $detail='')use(&$results):void{$results[]=['name'=>$name,'ok'=>$ok,'detail'=>$detail];};
$v=require $root.'/config/version.php';
$test('Final-Master-Phase gesetzt',($v['phase']??0)===27);
$test('Final-Master-Version gesetzt',($v['version']??'')==='5.0.0-RC.5.0');
foreach(['CHANGELOG.md','SECURITY.md','UPGRADE.md','docs/release/SUPPORT_MATRIX.md','docs/release/RELEASE_NOTES_RC_5_0.md','docs/FINAL_MASTER_KONSOLIDIERUNG.md','FINAL_MASTER_MANIFEST.json','tools/build_release.php','build_release.bat','build_release.ps1'] as $f)$test($f,is_file($root.'/'.$f));
$env=file_get_contents($root.'/.env.example');
$test('Produktions-Debug deaktiviert',str_contains($env,'APP_DEBUG=false'));
$test('Zeitzone Europe/Berlin',str_contains($env,'APP_TIMEZONE=Europe/Berlin'));
$test('Keine echte .env im Projekt',!is_file($root.'/.env'));
$test('Keine Git-Metadaten im Projekt',!is_dir($root.'/.git'));
$failed=count(array_filter($results,fn($r)=>!$r['ok'])); $passed=count($results)-$failed;
$out=['executed_at'=>date(DATE_ATOM),'passed'=>$passed,'failed'=>$failed,'results'=>$results];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
$md="# Phase 22 – Buildprüfung\n\nBestanden: **$passed**  \nFehlgeschlagen: **$failed**\n\n";
foreach($results as $r)$md.='- '.($r['ok']?'[x]':'[ ]').' '.$r['name'].($r['detail']!==''?' – '.$r['detail']:'')."\n";
file_put_contents(__DIR__.'/RESULTS.md',$md); echo $md; exit($failed===0?0:1);
