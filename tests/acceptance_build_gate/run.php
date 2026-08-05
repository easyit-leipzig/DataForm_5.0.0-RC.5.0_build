<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');
$checks = [];
$add = static function(string $name, bool $ok, string $detail='') use (&$checks): void {
    $checks[]=['name'=>$name,'status'=>$ok?'PASS':'FAIL','detail'=>$detail];
};
$read = static function(string $path): ?array {
    if (!is_file($path)) return null;
    $d=json_decode((string)file_get_contents($path), true);
    return is_array($d)?$d:null;
};
$full=$read($root.'/tests/database_acceptance/FULL_RESULTS.json');
$status=$read($root.'/tests/database_acceptance_status/RESULTS.json');
$compare=$read($root.'/tests/installation_compare/RESULTS.json');
$add('Aktueller Build', $build==='5.0.0-RC.5.build.0124', $build);
$add('Datenbank-Gesamtabnahme vorhanden', is_array($full));
$add('Datenbank-Gesamtabnahme bestanden', is_array($full) && ($full['build']??'')===$build && ($full['database_acceptance_complete']??false)===true && (int)($full['failed']??1)===0 && (int)($full['blocked']??1)===0);
$add('Abnahmestatus PASSED', is_array($status) && ($status['build']??'')===$build && ($status['status']??'')==='PASSED' && (int)($status['failed']??1)===0 && (int)($status['blocked']??1)===0);
$add('Installationsvergleich PASSED', is_array($compare) && ($compare['build']??'')===$build && ($compare['status']??'')==='PASSED' && (int)($compare['failed']??1)===0 && (int)($compare['blocked']??1)===0);
$failed=count(array_filter($checks, fn($c)=>$c['status']==='FAIL'));
$passed=count($checks)-$failed;
$out=['executed_at'=>date(DATE_ATOM),'build'=>$build,'status'=>$failed===0?'PASSED':'FAILED','passed'=>$passed,'failed'=>$failed,'blocked'=>0,'checks'=>$checks];
file_put_contents(__DIR__.'/RESULTS.json', json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
$md="# Acceptance-Build-Gate {$build}\n\n- Status: **{$out['status']}**\n- Bestanden: **{$passed}**\n- Fehlgeschlagen: **{$failed}**\n\n| Status | Prüfung | Detail |\n|---|---|---|\n";
foreach($checks as $c){$md.="| {$c['status']} | {$c['name']} | ".str_replace('|','\\|',$c['detail'])." |\n";}
file_put_contents(__DIR__.'/RESULTS.md',$md);
if ($failed===0) {
    echo "ACCEPTANCE-BUILD-GATE: PASSED\n";
} else {
    echo "ACCEPTANCE-BUILD-GATE: FAILED ({$failed})\n";
    foreach ($checks as $check) {
        if (($check['status'] ?? '') === 'FAIL') {
            echo "[FAIL] {$check['name']}" . (($check['detail'] ?? '') !== '' ? ": {$check['detail']}" : '') . "\n";
        }
    }
}
exit($failed===0?0:1);
