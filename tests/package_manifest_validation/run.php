<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');
$manifestFile = $root . '/tests/package_integrity/PACKAGE_MANIFEST.json';
$checks = [];
$add = static function (string $id, bool $ok, string $detail = '') use (&$checks): void {
    $checks[] = ['id' => $id, 'status' => $ok ? 'PASS' : 'FAIL', 'detail' => $detail];
};

$add('manifest-present', is_file($manifestFile), 'tests/package_integrity/PACKAGE_MANIFEST.json');
$data = null;
if (is_file($manifestFile)) {
    $raw = file_get_contents($manifestFile);
    $data = is_string($raw) ? json_decode($raw, true) : null;
}
$add('manifest-valid-json', is_array($data), is_array($data) ? 'gültiges JSON' : 'ungültiges JSON');

$entries = [];
if (is_array($data)) {
    $declared = (string)($data['version'] ?? '');
    $add('manifest-build', $declared === $build, $declared);
    $entries = $data['files'] ?? $data['inventory'] ?? [];
    $add('manifest-files-present', is_array($entries) && count($entries) > 100, is_array($entries) ? count($entries) . ' Einträge' : 'keine Dateiliste');

    $paths = [];
    $hashesValid = true;
    foreach ($entries as $key => $entry) {
        if (is_array($entry)) {
            $path = (string)($entry['path'] ?? (is_string($key) ? $key : ''));
            $hash = (string)($entry['sha256'] ?? '');
        } else {
            $path = is_string($key) ? $key : '';
            $hash = '';
        }
        if ($path !== '') { $paths[] = str_replace('\\', '/', $path); }
        if ($hash !== '' && preg_match('/^[a-f0-9]{64}$/', $hash) !== 1) { $hashesValid = false; }
    }
    $add('manifest-paths-unique', count($paths) === count(array_unique($paths)), count($paths) . ' Pfade');
    $add('manifest-sha256-format', $hashesValid, 'SHA-256-Format');

    $requiredPrefixes = ['app/', 'config/', 'public/', 'tests/'];
    $missing = [];
    foreach ($requiredPrefixes as $prefix) {
        if (!array_filter($paths, static fn(string $p): bool => str_starts_with($p, $prefix))) { $missing[] = $prefix; }
    }
    $add('required-directories-covered', $missing === [], $missing === [] ? implode(', ', $requiredPrefixes) : 'Fehlt: ' . implode(', ', $missing));
} else {
    foreach (['manifest-build','manifest-files-present','manifest-paths-unique','manifest-sha256-format','required-directories-covered'] as $id) {
        $add($id, false, 'Manifest nicht lesbar');
    }
}

$failed = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'FAIL'));
$result = [
    'schema' => 'dataform.package-manifest-validation/v1',
    'generated_at' => gmdate('c'),
    'build' => $build,
    'manifest_valid' => $failed === 0,
    'passed' => count($checks) - $failed,
    'failed' => $failed,
    'checks' => $checks,
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
$md = "# Paketmanifest-Validierung {$build}\n\n- Gültig: **" . ($failed === 0 ? 'JA' : 'NEIN') . "**\n- Bestanden: **{$result['passed']}**\n- Fehlgeschlagen: **{$failed}**\n\n| Prüfung | Status | Detail |\n|---|---|---|\n";
foreach ($checks as $check) { $md .= "| {$check['id']} | {$check['status']} | " . str_replace('|', '\\|', (string)$check['detail']) . " |\n"; }
file_put_contents(__DIR__ . '/RESULTS.md', $md);
echo json_encode(['status' => $failed === 0 ? 'passed' : 'failed', 'passed' => $result['passed'], 'failed' => $failed], JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($failed === 0 ? 0 : 1);
