<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$checks = [];
$add = static function (string $name, string $status, string $detail = '') use (&$checks): void {
    $checks[] = ['name' => $name, 'status' => $status, 'detail' => $detail];
};

$requiredExtensions = ['json', 'session', 'pdo', 'fileinfo', 'mbstring'];
foreach ($requiredExtensions as $extension) {
    $add('PHP-Erweiterung ' . $extension, extension_loaded($extension) ? 'PASS' : 'BLOCKED', extension_loaded($extension) ? '' : 'In der Zielumgebung aktivieren.');
}
$add('PHP-Erweiterung pdo_mysql', extension_loaded('pdo_mysql') ? 'PASS' : 'BLOCKED', extension_loaded('pdo_mysql') ? '' : 'Für MySQL/MariaDB-Zieltests erforderlich.');
$add('PHP-Erweiterung zip', extension_loaded('zip') ? 'PASS' : 'BLOCKED', extension_loaded('zip') ? '' : 'Für ZIP-Paketverwaltung erforderlich.');
$add('PHP-Version >= 8.1', version_compare(PHP_VERSION, '8.1.0', '>=' ) ? 'PASS' : 'FAIL', PHP_VERSION);

$envFile = $root . '/.env';
$envExample = $root . '/.env.example';
$add('.env.example vorhanden', is_file($envExample) ? 'PASS' : 'FAIL');
$add('Keine produktive .env im Paket', !is_file($envFile) ? 'PASS' : 'FAIL', is_file($envFile) ? 'Geheimnisdatei darf nicht ausgeliefert werden.' : '');

$runtimeDirs = ['storage', 'storage/logs', 'storage/cache', 'storage/sessions'];
foreach ($runtimeDirs as $relative) {
    $path = $root . '/' . $relative;
    if (!is_dir($path)) {
        $add('Laufzeitverzeichnis ' . $relative, 'BLOCKED', 'In Zielumgebung anlegen und nur dem PHP-Prozess Schreibrechte geben.');
        continue;
    }
    $add('Laufzeitverzeichnis ' . $relative, is_writable($path) ? 'PASS' : 'BLOCKED', is_writable($path) ? '' : 'Nicht beschreibbar.');
}

$dangerous = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if (!$file->isFile()) continue;
    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    $base = basename($relative);
    if ($base === '.env' || preg_match('/\.(bak|old|orig|swp|tmp)$/i', $base) || str_starts_with($relative, '.git/')) {
        $dangerous[] = $relative;
    }
}
$add('Keine Geheimnis-/Backup-/VCS-Dateien', $dangerous === [] ? 'PASS' : 'FAIL', implode(', ', $dangerous));

$recommendedIni = [
    'display_errors' => '0',
    'log_errors' => '1',
    'session.use_strict_mode' => '1',
    'session.cookie_httponly' => '1',
];
foreach ($recommendedIni as $key => $expected) {
    $actual = (string)ini_get($key);
    $add('PHP-Konfiguration ' . $key, $actual === $expected ? 'PASS' : 'WARN', "Ist={$actual}; empfohlen={$expected}");
}

$passed = count(array_filter($checks, fn(array $c): bool => $c['status'] === 'PASS'));
$failed = count(array_filter($checks, fn(array $c): bool => $c['status'] === 'FAIL'));
$blocked = count(array_filter($checks, fn(array $c): bool => $c['status'] === 'BLOCKED'));
$warn = count(array_filter($checks, fn(array $c): bool => $c['status'] === 'WARN'));
$result = [
    'executed_at' => date(DATE_ATOM),
    'build' => '5.0.0-RC.5.build.0048',
    'php_version' => PHP_VERSION,
    'passed' => $passed,
    'failed' => $failed,
    'blocked' => $blocked,
    'warnings' => $warn,
    'checks' => $checks,
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$md = "# Produktionsbereitschaft RC.5.build.0048\n\n- Bestanden: **{$passed}**\n- Fehlgeschlagen: **{$failed}**\n- Blockiert durch Zielumgebung: **{$blocked}**\n- Warnungen: **{$warn}**\n\n| Status | Prüfung | Detail |\n|---|---|---|\n";
foreach ($checks as $c) {
    $detail = str_replace('|', '\\|', $c['detail']);
    $md .= "| {$c['status']} | {$c['name']} | {$detail} |\n";
    echo "[{$c['status']}] {$c['name']}" . ($c['detail'] !== '' ? ': ' . $c['detail'] : '') . PHP_EOL;
}
file_put_contents(__DIR__ . '/RESULTS.md', $md);
exit($failed === 0 ? 0 : 1);
