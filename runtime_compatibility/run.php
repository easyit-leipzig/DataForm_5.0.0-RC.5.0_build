<?php
declare(strict_types=1);
use EasyDidak\Core\Config;
use EasyDidak\Services\RuntimeCompatibility;

$root = dirname(__DIR__, 2);
require $root . '/autoload.php';
Config::load($root);
$profile = (new RuntimeCompatibility($root))->profile();
$checks = [
    'PHP mindestens 8.2' => version_compare(PHP_VERSION, '8.2.0', '>='),
    'Profil enthält php.ini' => array_key_exists('ini', $profile['php']),
    'Profil enthält Webserver' => isset($profile['webserver']['software']),
    'Profil enthält Sessionprüfung' => isset($profile['session']['save_path_writable']),
    'Profil enthält Dateisystemprüfung' => isset($profile['filesystem']['storage']),
    'Version pre8' => $profile['application']['version'] === '4.0.0-RC.5.0-pre8',
    'Health-Controller vorhanden' => is_file($root . '/app/Controllers/HealthController.php'),
    'Health-Route registriert' => str_contains((string)file_get_contents($root . '/index.php'), "'/health'"),
];
$passed=0; $failed=0; $lines=[];
foreach($checks as $name=>$ok){$ok?++$passed:++$failed; $lines[]='- ['.($ok?'x':' ').'] '.$name; echo ($ok?'OK ':'FEHLER ').$name.PHP_EOL;}
$result="# Phase 24 – Runtime-Kompatibilität\n\nBestanden: $passed  \nFehlgeschlagen: $failed\n\n".implode("\n",$lines)."\n";
file_put_contents(__DIR__.'/RESULTS.md',$result);
file_put_contents(__DIR__.'/RESULTS.json',json_encode(['passed'=>$passed,'failed'=>$failed,'checks'=>$checks,'profile'=>$profile],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
exit($failed===0?0:1);
