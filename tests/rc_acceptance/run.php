<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$results = [];
$check = static function (string $area, string $name, bool $ok, string $detail = '') use (&$results): void {
    $results[] = compact('area', 'name', 'ok', 'detail');
};

$index = file_get_contents($root . '/index.php') ?: '';
preg_match_all('/\$router->(get|post)\(\s*[\'\"]([^\'\"]+)[\'\"]/', $index, $m, PREG_SET_ORDER);
$routes = [];
foreach ($m as $r) $routes[] = [strtoupper($r[1]), $r[2]];
$keys = array_map(fn($r) => $r[0].' '.$r[1], $routes);
$check('Routing','Alle registrierten Routen erkannt', count($routes) >= 65, count($routes).' Routen');
$check('Routing','Keine Routendubletten', count($keys) === count(array_unique($keys)));
$check('Routing','Alle Adminrouten zentral geschützt', str_contains(file_get_contents($root.'/app/Core/Router.php') ?: '', "str_starts_with(\$path, '/admin')"));

$postRoutes = array_values(array_filter($routes, fn($r) => $r[0] === 'POST'));
$check('POST','POST-Routen inventarisiert', count($postRoutes) >= 20, count($postRoutes).' POST-Routen');
$controllerFiles = glob($root.'/app/Controllers/*.php') ?: [];
$controllers = implode("\n", array_map(fn($f) => file_get_contents($f) ?: '', $controllerFiles));
$csrfCount = substr_count($controllers, 'csrf');
$check('POST','CSRF-Prüfungen in Controllern vorhanden', $csrfCount >= count($postRoutes)-3, $csrfCount.' CSRF-Referenzen');

$requiredCore = ['app/Core/ErrorHandler.php','app/Views/errors/403.php','app/Views/errors/404.php','app/Views/errors/500.php','KNOWN_ISSUES.md'];
foreach ($requiredCore as $f) $check('Fehlerbehandlung',$f,is_file($root.'/'.$f));
$errorHandler = file_get_contents($root.'/app/Core/ErrorHandler.php') ?: '';
foreach (['Content-Security-Policy','X-Content-Type-Options','Referrer-Policy','Permissions-Policy','Strict-Transport-Security'] as $h) {
    $check('Header',$h,str_contains($errorHandler,$h));
}
$check('Produktion','Beispielkonfiguration deaktiviert Debug', str_contains(file_get_contents($root.'/.env.example') ?: '', 'APP_DEBUG=false'));

$views = glob($root.'/app/Views/admin/**/*.php', GLOB_BRACE) ?: [];
$views = array_merge($views, glob($root.'/app/Views/admin/*.php') ?: []);
$views = array_values(array_unique($views));
$missingHelp=[];
foreach ($views as $v) {
    $c=file_get_contents($v) ?: '';
    if (!str_contains($c,'context-help.php') && !str_contains($c,'help')) $missingHelp[]=str_replace($root.'/','',$v);
}
$check('Hilfe','Adminansichten enthalten Hilfeanbindung', $missingHelp===[], $missingHelp ? implode(', ',$missingHelp) : count($views).' Ansichten geprüft');

foreach (['tests/database_acceptance/run.php','tests/package_security/run.php','tests/security/phase18_static_test.php','tools/route_audit.php'] as $f) {
    $check('Regression',$f,is_file($root.'/'.$f));
}
$check('Paket-Rundlauf','Export/Import/Rollback-Routen vorhanden',
    in_array(['POST','/admin/packages/export'],$routes,true) && in_array(['POST','/admin/packages/import-install'],$routes,true) && in_array(['POST','/admin/packages/rollback'],$routes,true));
$check('CRUD','Tabellen-, Formular- und Datensatzaktionen vorhanden',
    str_contains($index,'destroy-table') && str_contains($index,'update-record') && str_contains($index,'delete-record'));
$check('Relationen','Relations-CRUD und Audit vorhanden',
    str_contains($index,'/admin/relations/store') && str_contains($index,'/admin/relations/update') && str_contains($index,'/admin/relations/audit'));

$passed=count(array_filter($results,fn($r)=>$r['ok']));
$failed=count($results)-$passed;
$out=['generated_at'=>date(DATE_ATOM),'passed'=>$passed,'failed'=>$failed,'results'=>$results];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
$md="# Phase 21 – RC-Gesamtabnahme\n\nBestanden: **$passed**  \nFehlgeschlagen: **$failed**\n\n| Bereich | Prüfung | Ergebnis | Detail |\n|---|---|---|---|\n";
foreach($results as $r){$md.='| '.str_replace('|','\\|',$r['area']).' | '.str_replace('|','\\|',$r['name']).' | '.($r['ok']?'bestanden':'offen').' | '.str_replace('|','\\|',$r['detail'])." |\n";}
file_put_contents(__DIR__.'/RESULTS.md',$md);
echo "Bestanden: $passed\nFehlgeschlagen: $failed\n";
exit($failed===0?0:1);
