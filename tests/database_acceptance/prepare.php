<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$currentBuild = (string)($version['version'] ?? 'unknown');
require_once $root . '/tests/support/load_env.php';
dataformLoadEnvFile($root . '/.env.target');

$required = [
    'database/releases/phase19/clean_schema.sql',
    'database/releases/phase19/demo_data.sql',
    'database/releases/phase19/rc4_baseline.sql',
    'database/releases/phase19/upgrade_rc4_to_rc5.sql',
    'database/releases/phase19/rollback_rc5_to_rc4.sql',
];
$checks = [];
foreach ($required as $relative) {
    $path = $root . '/' . $relative;
    $ok = is_file($path) && is_readable($path) && filesize($path) > 0;
    $checks[] = ['name' => $relative, 'status' => $ok ? 'PASS' : 'FAIL', 'detail' => $ok ? hash_file('sha256', $path) : 'Datei fehlt, ist leer oder nicht lesbar'];
}

$prefix = dataformEnv('EASYDIDAK_TEST_PREFIX', null, 'dataform_rc5_test');
$prefixOk = preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,40}$/', $prefix) === 1
    && str_contains(strtolower($prefix), 'test');
$checks[] = ['name' => 'Sicheres Testdatenbank-Präfix', 'status' => $prefixOk ? 'PASS' : 'FAIL', 'detail' => $prefix];

$allow = strtoupper(dataformEnv('EASYDIDAK_TEST_ALLOW_DESTRUCTIVE', null, 'NO')) === 'YES';
$checks[] = [
    'name' => 'Explizite Freigabe destruktiver Testdatenbanken',
    'status' => $allow ? 'PASS' : 'BLOCKED',
    'detail' => $allow ? 'EASYDIDAK_TEST_ALLOW_DESTRUCTIVE=YES' : 'Vor dem echten Lauf in .env.target auf YES setzen',
];

$databases = [
    $prefix . '_clean',
    $prefix . '_demo',
    $prefix . '_upgrade',
    $prefix . '_rc4ref',
];
$failed = count(array_filter($checks, fn(array $c): bool => $c['status'] === 'FAIL'));
$blocked = count(array_filter($checks, fn(array $c): bool => $c['status'] === 'BLOCKED'));
$result = [
    'executed_at' => date(DATE_ATOM),
    'build'=>$currentBuild,
    'ready' => $failed === 0 && $blocked === 0,
    'failed' => $failed,
    'blocked' => $blocked,
    'databases_to_drop_and_recreate' => $databases,
    'checks' => $checks,
];
file_put_contents(__DIR__ . '/PREPARE_RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$md = "# Datenbankabnahme – Vorbereitung\n\n";
$md .= "- Build: `{$result['build']}`\n- Ausführungsbereit: **" . ($result['ready'] ? 'JA' : 'NEIN') . "**\n- Fehler: **{$failed}**\n- Blockiert: **{$blocked}**\n\n";
$md .= "## Ausschließlich betroffene Testdatenbanken\n\n";
foreach ($databases as $db) { $md .= "- `{$db}`\n"; }
$md .= "\n| Status | Prüfung | Detail |\n|---|---|---|\n";
foreach ($checks as $check) {
    $detail = str_replace('|', '\\|', (string)$check['detail']);
    $md .= "| {$check['status']} | {$check['name']} | {$detail} |\n";
    echo "[{$check['status']}] {$check['name']}\n";
}
file_put_contents(__DIR__ . '/PREPARE_RESULTS.md', $md);
exit($failed > 0 ? 1 : ($blocked > 0 ? 3 : 0));
