<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$expectedVersion = '5.0.0-RC.5.build.0122';
$expectedBuild = 122;
$statusFile = $root . '/BUILD_STATUS.md';
$status = is_file($statusFile) ? (string)file_get_contents($statusFile) : '';
$directory = basename($root);

$checks = [
    ['id' => 'config-version', 'ok' => ($version['version'] ?? '') === $expectedVersion, 'detail' => (string)($version['version'] ?? '')],
    ['id' => 'config-build', 'ok' => (int)($version['build'] ?? -1) === $expectedBuild, 'detail' => (string)($version['build'] ?? '')],
    ['id' => 'config-phase', 'ok' => (int)($version['phase'] ?? -1) === $expectedBuild, 'detail' => (string)($version['phase'] ?? '')],
    ['id' => 'config-revision', 'ok' => ($version['revision'] ?? '') === 'RC.5.build.0122', 'detail' => (string)($version['revision'] ?? '')],
    ['id' => 'build-status-version', 'ok' => str_contains($status, '- Version: ' . $expectedVersion), 'detail' => 'BUILD_STATUS.md'],
    ['id' => 'build-status-number', 'ok' => str_contains($status, '- Build: 122'), 'detail' => 'BUILD_STATUS.md'],
    ['id' => 'build-status-channel', 'ok' => str_contains($status, '- Status: WORK-BUILD'), 'detail' => 'BUILD_STATUS.md'],
    ['id' => 'directory-version', 'ok' => str_ends_with($directory, $expectedVersion), 'detail' => $directory],
];
$passed = count(array_filter($checks, static fn(array $check): bool => $check['ok']));
$total = count($checks);
$result = [
    'schema' => 'dataform-build-metadata/v1',
    'build' => $expectedVersion,
    'status' => $passed === $total ? 'passed' : 'failed',
    'metadata_consistent' => $passed === $total,
    'passed' => $passed,
    'failed' => $total - $passed,
    'total' => $total,
    'checks' => $checks,
    'generated_at' => gmdate('c'),
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);
$lines = ['# Build-Metadatenprüfung RC.5.build.0122', '', '- Status: **' . strtoupper($result['status']) . '**', '- Bestanden: **' . $passed . '/' . $total . '**', '', '| Prüfung | Ergebnis | Detail |', '|---|---:|---|'];
foreach ($checks as $check) {
    $lines[] = '| `' . $check['id'] . '` | ' . ($check['ok'] ? 'PASS' : 'FAIL') . ' | ' . str_replace('|', '\\|', (string)$check['detail']) . ' |';
}
file_put_contents(__DIR__ . '/RESULTS.md', implode(PHP_EOL, $lines) . PHP_EOL);
fwrite(STDOUT, json_encode(['status' => $result['status'], 'passed' => $passed, 'total' => $total], JSON_UNESCAPED_SLASHES) . PHP_EOL);
exit($passed === $total ? 0 : 1);
