<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/tests/support/load_env.php';
dataformLoadEnvFile($root . '/.env.target');

$checks = [];
$add = static function (string $name, string $status, string $detail) use (&$checks): void {
    $checks[] = compact('name', 'status', 'detail');
};

$add('PHP-Version', version_compare(PHP_VERSION, '8.1.0', '>=') ? 'PASS' : 'FAIL', PHP_VERSION);
$add('PDO', extension_loaded('pdo') ? 'PASS' : 'FAIL', extension_loaded('pdo') ? 'geladen' : 'fehlt');
$add('PDO MySQL', extension_loaded('pdo_mysql') ? 'PASS' : 'BLOCKED', extension_loaded('pdo_mysql') ? 'geladen' : 'fehlt');

$host = dataformEnv('DB_HOST', 'EASYDIDAK_TEST_HOST', '127.0.0.1');
$port = dataformEnv('DB_PORT', 'EASYDIDAK_TEST_PORT', '3306');
$db   = dataformEnv('DB_DATABASE', null, '');
$user = dataformEnv('DB_USERNAME', 'EASYDIDAK_TEST_USER', 'root');
$pass = dataformEnv('DB_PASSWORD', 'EASYDIDAK_TEST_PASSWORD', '');

if (!extension_loaded('pdo_mysql')) {
    $add('Datenbankverbindung', 'BLOCKED', 'pdo_mysql fehlt; Verbindung nicht geprüft.');
} elseif ($user === '') {
    $add('Datenbankparameter', 'BLOCKED', 'DB_USERNAME fehlt.');
} else {
    try {
        $dsn = "mysql:host={$host};port={$port};charset=utf8mb4" . ($db !== '' ? ";dbname={$db}" : '');
        $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
        $server = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
        $target = "{$host}:{$port}" . ($db !== '' ? "/{$db}" : ' (Serverebene)');
        $add('Datenbankverbindung', 'PASS', "{$target}; Server {$server}");
    } catch (Throwable $e) {
        $add('Datenbankverbindung', 'FAIL', $e->getMessage());
    }
}

$failed = count(array_filter($checks, fn(array $c): bool => $c['status'] === 'FAIL'));
$blocked = count(array_filter($checks, fn(array $c): bool => $c['status'] === 'BLOCKED'));
$passed = count(array_filter($checks, fn(array $c): bool => $c['status'] === 'PASS'));
$result = ['executed_at' => date(DATE_ATOM), 'build' => '5.0.0-RC.5.build.0048', 'passed' => $passed, 'failed' => $failed, 'blocked' => $blocked, 'checks' => $checks];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$md = "# Datenbank-Preflight RC.5.build.0048\n\n- Bestanden: **{$passed}**\n- Fehlgeschlagen: **{$failed}**\n- Blockiert: **{$blocked}**\n\n| Status | Prüfung | Detail |\n|---|---|---|\n";
foreach ($checks as $check) {
    $detail = str_replace('|', '\\|', $check['detail']);
    $md .= "| {$check['status']} | {$check['name']} | {$detail} |\n";
    echo "[{$check['status']}] {$check['name']}: {$check['detail']}\n";
}
file_put_contents(__DIR__ . '/RESULTS.md', $md);
exit($failed > 0 ? 1 : ($blocked > 0 ? 3 : 0));
