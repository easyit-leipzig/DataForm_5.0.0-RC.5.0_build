<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');
$files = [
    'policy' => $root . '/app/Core/HttpsPolicy.php',
    'security' => $root . '/config/security.php',
    'index' => $root . '/index.php',
    'error' => $root . '/app/Core/ErrorHandler.php',
    'env' => $root . '/.env.example',
];
$content = [];
foreach ($files as $key => $file) { $content[$key] = is_file($file) ? (string)file_get_contents($file) : ''; }
$checks=[]; $add=static function(string $id,bool $ok,string $detail='')use(&$checks):void{$checks[]=['id'=>$id,'ok'=>$ok,'detail'=>$detail];};
$add('build-binding', $build === '5.0.0-RC.5.build.0122', $build);
$add('policy-class', str_contains($content['policy'], 'final class HttpsPolicy'));
$add('direct-https-detection', str_contains($content['policy'], "SERVER_PORT") && str_contains($content['policy'], "HTTPS"));
$add('trusted-proxy-only', str_contains($content['policy'], 'isTrustedProxy()') && str_contains($content['policy'], 'HTTP_X_FORWARDED_PROTO'));
$add('safe-host-validation', str_contains($content['policy'], 'TrustedHostResolver::trustedHost()'));
$add('permanent-redirect', str_contains($content['policy'], "true, 308"));
$add('https-enforce-config', str_contains($content['security'], "HTTPS_ENFORCE"));
$add('hsts-opt-in-config', str_contains($content['security'], "HSTS_ENABLED"));
$add('hsts-bounded-max-age', str_contains($content['policy'], 'min(63072000') && str_contains($content['policy'], 'max(300'));
$add('startup-enforcement', str_contains($content['index'], 'HttpsPolicy::enforce();'));
$add('conditional-hsts', str_contains($content['error'], 'HttpsPolicy::hstsEnabled()'));
$add('safe-defaults', str_contains($content['env'], 'HTTPS_ENFORCE=false') && str_contains($content['env'], 'HSTS_ENABLED=false'));
$failed=count(array_filter($checks,fn($c)=>!$c['ok'])); $passed=count($checks)-$failed;
$out=['executed_at'=>date(DATE_ATOM),'build'=>$build,'https_deployment_policy_valid'=>$failed===0,'passed'=>$passed,'failed'=>$failed,'checks'=>$checks];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).PHP_EOL);
$md="# HTTPS-Bereitstellungsrichtlinie {$build}\n\n- Status: **".($failed===0?'PASS':'FAIL')."**\n- Bestanden: **{$passed}/".count($checks)."**\n\n| Prüfung | Ergebnis | Detail |\n|---|---:|---|\n";
foreach($checks as $c){$md.='| '.$c['id'].' | '.($c['ok']?'PASS':'FAIL').' | '.str_replace('|','\\|',$c['detail'])." |\n";}
file_put_contents(__DIR__.'/RESULTS.md',$md);
echo $failed===0?"HTTPS-Bereitstellungsrichtlinie gültig.\n":"HTTPS-Bereitstellungsrichtlinie ungültig: {$failed} Fehler.\n";
exit($failed===0?0:1);
