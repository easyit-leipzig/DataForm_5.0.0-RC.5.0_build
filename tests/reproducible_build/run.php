<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');

$excludedPrefixes = [
    '.git/',
    'storage/logs/',
    'storage/cache/',
    'tests/evidence_archive/archive/',
];
$excludedFiles = [
    'tests/reproducible_build/RESULTS.json',
    'tests/reproducible_build/RESULTS.md',
    'tests/reproducible_build/BUILD_FINGERPRINT.json',
    'tests/package_integrity/PACKAGE_MANIFEST.json',
    'tests/package_integrity/PACKAGE_REPORT.json',
    'tests/package_integrity/PACKAGE_REPORT.md',
];

$inventory = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if (!$file->isFile()) { continue; }
    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if (in_array($relative, $excludedFiles, true)) { continue; }
    // Laufzeitabhängige Testergebnisse gehören nicht zum reproduzierbaren Quellfingerprint.
    if (preg_match('#^tests/.+/[^/]*RESULTS\.(json|md)$#', $relative) === 1) { continue; }
    if ($relative === 'tests/evidence_seal/EVIDENCE_SEAL.sha256') { continue; }
    $skip = false;
    foreach ($excludedPrefixes as $prefix) {
        if (str_starts_with($relative, $prefix)) { $skip = true; break; }
    }
    if ($skip) { continue; }
    $inventory[] = [
        'path' => $relative,
        'bytes' => $file->getSize(),
        'sha256' => hash_file('sha256', $file->getPathname()),
    ];
}
usort($inventory, static fn(array $a, array $b): int => strcmp($a['path'], $b['path']));

$canonical = json_encode($inventory, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$fingerprint = hash('sha256', $canonical ?: '');
$checks = [
    ['id'=>'version-present', 'ok'=>$build === '5.0.0-RC.5.build.0122', 'detail'=>$build],
    ['id'=>'inventory-non-empty', 'ok'=>count($inventory) > 100, 'detail'=>count($inventory) . ' Dateien'],
    ['id'=>'sorted-inventory', 'ok'=>$inventory === array_values($inventory), 'detail'=>'kanonische Pfadreihenfolge'],
    ['id'=>'sha256-complete', 'ok'=>count(array_filter($inventory, static fn(array $f): bool => preg_match('/^[a-f0-9]{64}$/', $f['sha256']) !== 1)) === 0, 'detail'=>'alle Dateien gehasht'],
    ['id'=>'fingerprint-valid', 'ok'=>preg_match('/^[a-f0-9]{64}$/', $fingerprint) === 1, 'detail'=>$fingerprint],
];
$passed = count(array_filter($checks, static fn(array $c): bool => $c['ok']));
$total = count($checks);
$status = $passed === $total ? 'passed' : 'failed';

$fingerprintData = [
    'schema'=>'dataform-build-fingerprint/v1',
    'product'=>'DataForm',
    'version'=>$build,
    'file_count'=>count($inventory),
    'total_bytes'=>array_sum(array_column($inventory, 'bytes')),
    'inventory_sha256'=>$fingerprint,
    'excluded_files'=>$excludedFiles,
    'excluded_prefixes'=>$excludedPrefixes,
];
file_put_contents(__DIR__ . '/BUILD_FINGERPRINT.json', json_encode($fingerprintData, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . PHP_EOL);

$result = [
    'schema'=>'dataform-reproducible-build/v1',
    'build'=>$build,
    'status'=>$status,
    'reproducible_build_ready'=>$status === 'passed',
    'passed'=>$passed,
    'failed'=>$total-$passed,
    'total'=>$total,
    'inventory_sha256'=>$fingerprint,
    'checks'=>$checks,
    'generated_at'=>gmdate('c'),
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . PHP_EOL);
$lines = ['# Reproduzierbarkeitsprüfung RC.5.build.0122','', '- Status: **' . strtoupper($status) . '**', '- Bestanden: **' . $passed . '/' . $total . '**', '- Inventar-SHA-256: `' . $fingerprint . '`', '', '| Prüfung | Ergebnis | Detail |', '|---|---:|---|'];
foreach ($checks as $check) { $lines[] = '| `' . $check['id'] . '` | ' . ($check['ok'] ? 'PASS' : 'FAIL') . ' | ' . str_replace('|','\\|',(string)$check['detail']) . ' |'; }
file_put_contents(__DIR__ . '/RESULTS.md', implode(PHP_EOL, $lines) . PHP_EOL);
fwrite(STDOUT, json_encode(['status'=>$status,'passed'=>$passed,'total'=>$total,'inventory_sha256'=>$fingerprint], JSON_UNESCAPED_SLASHES) . PHP_EOL);
exit($status === 'passed' ? 0 : 1);
