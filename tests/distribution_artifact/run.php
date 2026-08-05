<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$expectedVersion = (string)($version['version'] ?? '');
$expectedDirs = ['dev_DataForm_' . $expectedVersion, 'DataForm_' . $expectedVersion];
$expectedDir = $expectedDirs[0];
$checks = [];

$add = static function (string $name, bool $ok, string $detail = '') use (&$checks): void {
    $checks[] = ['name' => $name, 'status' => $ok ? 'PASS' : 'FAIL', 'detail' => $detail];
};

$add('Versionsformat', preg_match('/^5\.0\.0-RC\.5\.build\.\d{4}$/', $expectedVersion) === 1, $expectedVersion);
$add('Paketverzeichnisname', in_array(basename($root), $expectedDirs, true), basename($root));
$add('BUILD_STATUS vorhanden', is_file($root . '/BUILD_STATUS.md'));
$add('Paketintegritaetsbericht vorhanden', is_file($root . '/tests/package_integrity/PACKAGE_REPORT.json'));
$add('Reproduzierbarkeits-Fingerprint vorhanden', is_file($root . '/tests/reproducible_build/BUILD_FINGERPRINT.json'));

$required = [
    'config/version.php',
    'BUILD_STATUS.md',
    'tests/work_completion_gate/RESULTS.json',
    'tests/package_integrity/PACKAGE_REPORT.json',
    'tests/reproducible_build/BUILD_FINGERPRINT.json',
];
$inventory = [];
foreach ($required as $relative) {
    $path = $root . '/' . $relative;
    if (is_file($path)) {
        $inventory[$relative] = ['sha256' => hash_file('sha256', $path), 'bytes' => filesize($path)];
    }
}
$add('Pflichtdateien inventarisiert', count($inventory) === count($required), count($inventory) . '/' . count($required));

$failed = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'FAIL'));
$result = [
    'schema' => 'dataform.distribution-artifact.v1',
    'generated_at' => gmdate('c'),
    'version' => $expectedVersion,
    'expected_package_directory' => $expectedDir,
    'artifact_ready' => $failed === 0,
    'passed' => count($checks) - $failed,
    'failed' => $failed,
    'checks' => $checks,
    'inventory' => $inventory,
];

file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
$md = "# Distributionsartefakt-Pruefung\n\n";
$md .= "- Version: `{$expectedVersion}`\n";
$md .= "- Artefakt bereit: " . ($result['artifact_ready'] ? 'JA' : 'NEIN') . "\n";
$md .= "- Bestanden: {$result['passed']}\n- Fehlgeschlagen: {$result['failed']}\n\n";
foreach ($checks as $c) {
    $md .= "- [{$c['status']}] {$c['name']}" . ($c['detail'] !== '' ? ": {$c['detail']}" : '') . "\n";
}
file_put_contents(__DIR__ . '/RESULTS.md', $md);

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($failed === 0 ? 0 : 1);
