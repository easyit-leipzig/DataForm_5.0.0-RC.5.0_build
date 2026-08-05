<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$currentBuild = (string)($version['version'] ?? 'unknown');
$steps = [];
$run = static function (string $name, string $script, bool $required) use (&$steps, $root): void {
    $output = [];
    $code = 0;
    exec('cd ' . escapeshellarg($root) . ' && ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script) . ' 2>&1', $output, $code);
    $status = $code === 0 ? 'PASS' : (($code === 3 || $code === 4 || !$required) ? 'BLOCKED' : 'FAIL');
    $steps[] = ['name'=>$name,'status'=>$status,'exit_code'=>$code,'output'=>implode("\n",$output)];
};
$run('Vorbereitung', 'tests/database_acceptance/prepare.php', false);
$run('Datenbank-Preflight', 'tests/database_preflight/run.php', false);
if (($steps[0]['status'] ?? '') === 'PASS' && ($steps[1]['status'] ?? '') === 'PASS') {
    $run('Neuinstallation, Upgrade und Rollback', 'tests/database_acceptance/run.php', true);
} else {
    $steps[]=['name'=>'Neuinstallation, Upgrade und Rollback','status'=>'BLOCKED','exit_code'=>3,'output'=>'Vorbereitung oder Preflight nicht bestanden.'];
}
$passed=count(array_filter($steps,fn($s)=>$s['status']==='PASS'));
$failed=count(array_filter($steps,fn($s)=>$s['status']==='FAIL'));
$blocked=count(array_filter($steps,fn($s)=>$s['status']==='BLOCKED'));
$result=['executed_at'=>date(DATE_ATOM),'build'=>$currentBuild,'passed'=>$passed,'failed'=>$failed,'blocked'=>$blocked,'database_acceptance_complete'=>$failed===0&&$blocked===0,'steps'=>$steps];
file_put_contents(__DIR__.'/FULL_RESULTS.json',json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
$md="# Vollständige Datenbankabnahme {$currentBuild}\n\n- Bestanden: **$passed**\n- Fehlgeschlagen: **$failed**\n- Blockiert: **$blocked**\n- Vollständig: **".($result['database_acceptance_complete']?'JA':'NEIN')."**\n\n| Status | Schritt | Exit-Code |\n|---|---|---:|\n";
foreach($steps as $s){
    $md.="| {$s['status']} | {$s['name']} | {$s['exit_code']} |\n";
    echo "[{$s['status']}] {$s['name']}\n";
    if ($s['status'] !== 'PASS' && trim((string)$s['output']) !== '') {
        echo "---------------- Fehlerausgabe ----------------\n";
        echo $s['output'] . "\n";
        echo "------------------------------------------------\n";
    }
}
$md.="\n## Ausgaben\n"; foreach($steps as $s){$md.="\n### {$s['name']}\n\n```text\n{$s['output']}\n```\n";}
file_put_contents(__DIR__.'/FULL_RESULTS.md',$md);
exit($failed>0?1:($blocked>0?3:0));
