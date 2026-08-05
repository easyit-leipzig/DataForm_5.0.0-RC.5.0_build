<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');
$integrity = (string)file_get_contents($root . '/app/Core/SessionIntegrity.php');
$auth = (string)file_get_contents($root . '/app/Core/Auth.php');
$config = (string)file_get_contents($root . '/config/session.php');
$env = (string)file_get_contents($root . '/.env.example');
$checks=[];
$add=static function(string $id,bool $ok,string $detail='')use(&$checks):void{$checks[]=['id'=>$id,'ok'=>$ok,'detail'=>$detail];};
$add('build-binding',$build==='5.0.0-RC.5.build.0122',$build);
$add('integrity-class',str_contains($integrity,'final class SessionIntegrity'));
$add('sha256-user-agent',str_contains($integrity,"hash('sha256', \$userAgent)"));
$add('constant-time-compare',str_contains($integrity,'hash_equals('));
$add('safe-empty-user-agent',str_contains($integrity,"unknown-user-agent"));
$add('configurable-binding',str_contains($config,"'bind_user_agent'") && str_contains($env,'SESSION_BIND_USER_AGENT=true'));
$add('login-binds-session',str_contains($auth,'SessionIntegrity::bindCurrentRequest();'));
$add('request-validates-session',str_contains($auth,'SessionIntegrity::validateCurrentRequest()'));
$add('mismatch-logs-out',str_contains($auth,'Die Sitzungsintegrität konnte nicht bestätigt werden'));
$add('logout-clears-binding',str_contains($auth,'SessionIntegrity::clear();'));
$failed=count(array_filter($checks,fn($c)=>!$c['ok']));$passed=count($checks)-$failed;
$out=['executed_at'=>date(DATE_ATOM),'build'=>$build,'session_integrity_policy_valid'=>$failed===0,'passed'=>$passed,'failed'=>$failed,'checks'=>$checks];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).PHP_EOL);
$md="# Session-Integritätsrichtlinie {$build}\n\n- Status: **".($failed===0?'PASS':'FAIL')."**\n- Bestanden: **{$passed}/".count($checks)."**\n\n| Prüfung | Ergebnis | Detail |\n|---|---:|---|\n";
foreach($checks as $c){$md.='| '.$c['id'].' | '.($c['ok']?'PASS':'FAIL').' | '.str_replace('|','\\|',$c['detail'])." |\n";}
file_put_contents(__DIR__.'/RESULTS.md',$md);
echo $failed===0?"Session-Integritätsrichtlinie gültig.\n":"Session-Integritätsrichtlinie ungültig: {$failed} Fehler.\n";
exit($failed===0?0:1);
