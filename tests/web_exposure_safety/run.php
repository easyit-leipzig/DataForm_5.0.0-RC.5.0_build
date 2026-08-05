<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');
$htaccess = is_file($root . '/.htaccess') ? (string)file_get_contents($root . '/.htaccess') : '';
$checks = [];
$add = static function(string $id, bool $ok, string $detail='') use (&$checks): void { $checks[]=['id'=>$id,'ok'=>$ok,'detail'=>$detail]; };
$add('build-binding', $build === '5.0.0-RC.5.build.0122', $build);
$add('indexes-disabled', str_contains($htaccess, 'Options -Indexes'));
foreach (['config','storage','app','database','tests','tools','build','docs'] as $dir) {
    $add('blocked-dir-'.$dir, preg_match('/RewriteRule[^\n]*'.preg_quote($dir,'/').'/', $htaccess) === 1, $dir);
}
foreach (['env','log','sql','md','json','lock','bak'] as $ext) {
    $add('blocked-ext-'.$ext, str_contains($htaccess, $ext), $ext);
}
$add('front-controller', str_contains($htaccess, 'RewriteRule ^ index.php [QSA,L]'));
$failed=count(array_filter($checks,fn($c)=>!$c['ok'])); $passed=count($checks)-$failed;
$out=['executed_at'=>date(DATE_ATOM),'build'=>$build,'web_exposure_safe'=>$failed===0,'passed'=>$passed,'failed'=>$failed,'checks'=>$checks];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
$md="# Web-Expositionsprüfung {$build}\n\n- Status: **".($failed===0?'PASS':'FAIL')."**\n- Bestanden: **{$passed}/".count($checks)."**\n\n| Prüfung | Ergebnis | Detail |\n|---|---:|---|\n";
foreach($checks as $c){$md.='| '.$c['id'].' | '.($c['ok']?'PASS':'FAIL').' | '.str_replace('|','\\|',$c['detail'])." |\n";}
file_put_contents(__DIR__.'/RESULTS.md',$md);
echo $failed===0?"Web-Exposition sicher.\n":"Web-Exposition unsicher: {$failed} Fehler.\n";
exit($failed===0?0:1);
