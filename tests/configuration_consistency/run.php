<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$appSource = is_file($root . '/config/app.php') ? (string) file_get_contents($root . '/config/app.php') : '';
$status = is_file($root . '/BUILD_STATUS.md') ? (string) file_get_contents($root . '/BUILD_STATUS.md') : '';
$provenance = json_decode((string) @file_get_contents($root . '/BUILD_PROVENANCE.json'), true);
$expected = '5.0.0-RC.5.build.0122';
$checks = [
 ['id'=>'version', 'ok'=>($version['version']??'')===$expected, 'detail'=>(string)($version['version']??'')],
 ['id'=>'build', 'ok'=>(int)($version['build']??-1)===122, 'detail'=>(string)($version['build']??'')],
 ['id'=>'phase', 'ok'=>(int)($version['phase']??-1)===122, 'detail'=>(string)($version['phase']??'')],
 ['id'=>'revision', 'ok'=>($version['revision']??'')==='RC.5.build.0122', 'detail'=>(string)($version['revision']??'')],
 ['id'=>'status', 'ok'=>($version['status']??'')==='WORK-BUILD', 'detail'=>(string)($version['status']??'')],
 ['id'=>'channel', 'ok'=>($version['channel']??'')==='work-build', 'detail'=>(string)($version['channel']??'')],
 ['id'=>'app-version-source', 'ok'=>str_contains($appSource, "(string)\$release['version']"), 'detail'=>'config/app.php uses release version'],
 ['id'=>'status-file', 'ok'=>str_contains($status,'- Build: 122') && str_contains($status,'- Phase: 122') && str_contains($status,'- Vorgänger: 5.0.0-RC.5.build.0121'), 'detail'=>'BUILD_STATUS.md'],
 ['id'=>'provenance-build', 'ok'=>is_array($provenance) && ($provenance['build']??'')===$expected, 'detail'=>(string)($provenance['build']??'')],
 ['id'=>'provenance-predecessor', 'ok'=>is_array($provenance) && ($provenance['predecessor']??'')==='5.0.0-RC.5.build.0121', 'detail'=>(string)($provenance['predecessor']??'')],
 ['id'=>'source-sha256', 'ok'=>is_array($provenance) && preg_match('/^[a-f0-9]{64}$/', (string)($provenance['source_archive_sha256']??''))===1, 'detail'=>(string)($provenance['source_archive_sha256']??'')],
];
$passed=count(array_filter($checks,fn($c)=>$c['ok'])); $total=count($checks);
$result=['schema'=>'dataform-configuration-consistency/v1','build'=>$expected,'status'=>$passed===$total?'passed':'failed','configuration_consistent'=>$passed===$total,'passed'=>$passed,'failed'=>$total-$passed,'total'=>$total,'checks'=>$checks,'generated_at'=>gmdate('c')];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).PHP_EOL);
$lines=['# Konfigurationskonsistenz Build 0122','','- Status: **'.strtoupper($result['status']).'**','- Bestanden: **'.$passed.'/'.$total.'**','','| Prüfung | Ergebnis | Detail |','|---|---:|---|']; foreach($checks as $c){$lines[]='| `'.$c['id'].'` | '.($c['ok']?'PASS':'FAIL').' | '.str_replace('|','\\|',(string)$c['detail']).' |';}
file_put_contents(__DIR__.'/RESULTS.md',implode(PHP_EOL,$lines).PHP_EOL);
echo json_encode(['status'=>$result['status'],'passed'=>$passed,'total'=>$total],JSON_UNESCAPED_SLASHES).PHP_EOL; exit($passed===$total?0:1);
