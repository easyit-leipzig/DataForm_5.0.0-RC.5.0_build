<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');
$htaccess = is_file($root . '/.htaccess') ? (string)file_get_contents($root . '/.htaccess') : '';
$checks = [];
$add = static function(string $id, bool $ok, string $detail='') use (&$checks): void { $checks[]=['id'=>$id,'ok'=>$ok,'detail'=>$detail]; };
$add('build-binding', $build === '5.0.0-RC.5.build.0122', $build);
$add('mod-headers-block', str_contains($htaccess, '<IfModule mod_headers.c>'));
$required = [
    'X-Content-Type-Options' => 'nosniff',
    'X-Frame-Options' => 'SAMEORIGIN',
    'Referrer-Policy' => 'strict-origin-when-cross-origin',
    'Permissions-Policy' => 'geolocation=(), camera=(), microphone=()',
    'Content-Security-Policy' => "default-src 'self'",
];
foreach ($required as $header => $value) {
    $add('header-' . strtolower(str_replace('_','-', $header)), str_contains($htaccess, $header) && str_contains($htaccess, $value), $header . ': ' . $value);
}
$add('powered-by-removed', str_contains($htaccess, 'Header always unset X-Powered-By'));
$add('csp-frame-ancestors', str_contains($htaccess, "frame-ancestors 'self'"));
$add('csp-object-none', str_contains($htaccess, "object-src 'none'"));
$add('no-global-hsts-on-http-work-build', !str_contains($htaccess, 'Strict-Transport-Security'), 'HSTS wird erst in einer bestätigten HTTPS-Zielumgebung aktiviert.');
$failed=count(array_filter($checks,fn($c)=>!$c['ok'])); $passed=count($checks)-$failed;
$out=['executed_at'=>date(DATE_ATOM),'build'=>$build,'http_security_headers_valid'=>$failed===0,'passed'=>$passed,'failed'=>$failed,'checks'=>$checks];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
$md="# HTTP-Sicherheitsheader {$build}\n\n- Status: **".($failed===0?'PASS':'FAIL')."**\n- Bestanden: **{$passed}/".count($checks)."**\n\n| Prüfung | Ergebnis | Detail |\n|---|---:|---|\n";
foreach($checks as $c){$md.='| '.$c['id'].' | '.($c['ok']?'PASS':'FAIL').' | '.str_replace('|','\\|',$c['detail'])." |\n";}
file_put_contents(__DIR__.'/RESULTS.md',$md);
echo $failed===0?"HTTP-Sicherheitsheader gültig.\n":"HTTP-Sicherheitsheader ungültig: {$failed} Fehler.\n";
exit($failed===0?0:1);
