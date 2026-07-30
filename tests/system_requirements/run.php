<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require $root . '/autoload.php';
\EasyDidak\Core\Config::load($root);

$failures = [];
$assert = static function (bool $condition, string $label) use (&$failures): void {
    echo ($condition ? '[OK] ' : '[FEHLER] ') . $label . PHP_EOL;
    if (!$condition) $failures[] = $label;
};

$service = new \EasyDidak\Services\SystemRequirements($root);
$report = $service->run();
$assert(isset($report['summary']['bestanden'], $report['summary']['warnungen'], $report['summary']['fehler']), 'Zusammenfassung vorhanden');
$assert(count($report['checks']) >= 20, 'Mindestens 20 Systemprüfungen');
$labels = array_column($report['checks'], 'label');
$assert(in_array('ZIP-Unterstützung (ext-zip)', $labels, true), 'ext-zip wird geprüft');
$assert(in_array('MariaDB/MySQL-Treiber (ext-pdo_mysql)', $labels, true), 'pdo_mysql wird geprüft');
$assert(in_array('Dateityperkennung (ext-fileinfo)', $labels, true), 'fileinfo wird geprüft');
$assert(str_contains(file_get_contents($root . '/build_release.ps1') ?: '', 'Compress-Archive'), 'PowerShell-ZIP-Fallback vorhanden');
$assert(str_contains(file_get_contents($root . '/build_release.bat') ?: '', 'build_release.ps1'), 'Batch startet PowerShell-Fallback');
$assert(str_contains(file_get_contents($root . '/tools/build_release.php') ?: '', '--stage-only'), 'Staging-Modus vorhanden');
$assert((require $root . '/config/version.php')['phase'] >= 23, 'Versionsstand mindestens Phase 23');

exit($failures === [] ? 0 : 1);
