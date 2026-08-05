<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$steps = [];
$run = static function (string $name, array $command, bool $required = true) use (&$steps, $root): void {
    $cmd = implode(' ', array_map('escapeshellarg', $command));
    $output = [];
    $code = 0;
    exec('cd ' . escapeshellarg($root) . ' && ' . $cmd . ' 2>&1', $output, $code);
    $steps[] = [
        'name' => $name,
        'status' => $code === 0 ? 'PASS' : ($required ? 'FAIL' : 'BLOCKED'),
        'exit_code' => $code,
        'output' => implode("\n", $output),
    ];
};

$run('Systemvoraussetzungen', [PHP_BINARY, 'tests/system_requirements/run.php']);
$run('Produktionskonfiguration', [PHP_BINARY, 'tests/production_readiness/run.php']);
$run('Datenbankabnahme-Vorbereitung', [PHP_BINARY, 'tests/database_acceptance/prepare.php'], false);
$run('Datenbank-Preflight', [PHP_BINARY, 'tests/database_preflight/run.php'], false);
$run('Browser-Smoke-Test', ['bash', 'tests/browser_smoke/run.sh']);
$run('Freigabe-/Nachweiskette', [PHP_BINARY, 'tests/sync_evidence_chain/run.php']);
foreach (glob($root . '/storage/logs/*.log') ?: [] as $runtimeLog) { @unlink($runtimeLog); }
$run('Paketintegrität', [PHP_BINARY, 'tests/package_integrity/run.php']);

if (!extension_loaded('pdo_mysql')) {
    $steps[] = ['name' => 'Neuinstallation, Upgrade und Rollback', 'status' => 'BLOCKED', 'exit_code' => 3, 'output' => 'pdo_mysql fehlt. Zieltest nicht ausgeführt.'];
} else {
    $run('Neuinstallation, Upgrade und Rollback', [PHP_BINARY, 'tests/database_acceptance/run.php'], true);
}

$passed = count(array_filter($steps, fn(array $s): bool => $s['status'] === 'PASS'));
$failed = count(array_filter($steps, fn(array $s): bool => $s['status'] === 'FAIL'));
$blocked = count(array_filter($steps, fn(array $s): bool => $s['status'] === 'BLOCKED'));
$result = ['executed_at' => date(DATE_ATOM), 'build' => '5.0.0-RC.5.build.0122', 'passed' => $passed, 'failed' => $failed, 'blocked' => $blocked, 'steps' => $steps];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$md = "# Zielumgebungs-Gesamtlauf RC.5.build.0084\n\n- Bestanden: **{$passed}**\n- Fehlgeschlagen: **{$failed}**\n- Blockiert: **{$blocked}**\n\n| Status | Prüfschritt | Exit-Code |\n|---|---|---:|\n";
foreach ($steps as $step) {
    $md .= "| {$step['status']} | {$step['name']} | {$step['exit_code']} |\n";
    echo "[{$step['status']}] {$step['name']}" . PHP_EOL;
}
$md .= "\n## Ausgaben\n";
foreach ($steps as $step) {
    $md .= "\n### {$step['name']}\n\n```text\n{$step['output']}\n```\n";
}
file_put_contents(__DIR__ . '/RESULTS.md', $md);
exit($failed === 0 ? 0 : 1);
