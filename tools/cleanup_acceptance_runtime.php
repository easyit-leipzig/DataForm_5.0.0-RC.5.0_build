<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$removed = [];
$patterns = [
    $root . '/storage/logs/*.log',
    $root . '/storage/tmp/*',
    $root . '/storage/cache/*',
    $root . '/tests/database_acceptance/LAST_ERROR.txt',
    $root . '/tests/database_acceptance/SCHEMA_DIFF.json',
];
foreach ($patterns as $pattern) {
    foreach (glob($pattern) ?: [] as $path) {
        if (is_file($path) || is_link($path)) {
            if (@unlink($path)) $removed[] = str_replace('\\', '/', substr($path, strlen($root) + 1));
        }
    }
}
echo '[PASS] Laufzeitartefakte bereinigt: ' . count($removed) . PHP_EOL;
foreach ($removed as $path) echo '  - ' . $path . PHP_EOL;
