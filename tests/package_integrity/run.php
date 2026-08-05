<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$expectedVersion = (string)($version['version'] ?? '');
$expectedBuild = (int)($version['build'] ?? 0);
$previousBuild = '5.0.0-RC.5.build.' . str_pad((string)max(0, $expectedBuild - 1), 4, '0', STR_PAD_LEFT);

$excludedRelative = [
    'tests/package_integrity/PACKAGE_MANIFEST.json',
    'tests/package_integrity/PACKAGE_REPORT.json',
    'tests/package_integrity/PACKAGE_REPORT.md',
];
$forbiddenNames = ['.env', '.env.local', '.env.production', 'id_rsa', 'id_ed25519'];
$forbiddenExtensions = ['key','pem','p12','pfx','sqlite','sqlite3','log','bak','tmp','swp'];
$checks = [];
$warnings = [];
$files = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);
foreach ($iterator as $file) {
    if (!$file->isFile()) continue;
    $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if (in_array($relative, $excludedRelative, true)) continue;
    // Generierte Testnachweise werden nicht in das stabile Paketquellen-Manifest aufgenommen.
    if (preg_match('#^tests/[^/]+/RESULTS\.(json|md)$#', $relative) === 1) continue;
    if (str_starts_with($relative, 'tests/evidence_archive/archive/')) continue;
    if ($relative === 'tests/evidence_seal/EVIDENCE_SEAL.sha256') continue;
    if ($relative === 'tests/reproducible_build/BUILD_FINGERPRINT.json') continue;
    if (str_starts_with($relative, '.git/') || str_contains($relative, '/.git/')) continue;
    $basename = basename($relative);
    $ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
    if (in_array($basename, $forbiddenNames, true) || in_array($ext, $forbiddenExtensions, true)) {
        $warnings[] = 'Potenziell unerwünschte Datei: ' . $relative;
    }
    $files[] = [
        'path' => $relative,
        'bytes' => $file->getSize(),
        'sha256' => hash_file('sha256', $file->getPathname()),
    ];
}
usort($files, static fn(array $a, array $b): int => strcmp($a['path'], $b['path']));

$buildStatus = file_get_contents($root . '/BUILD_STATUS.md') ?: '';
$checks[] = ['id'=>'version-config', 'ok'=>($version['version'] ?? '') === $expectedVersion && ($version['build'] ?? 0) === $expectedBuild, 'detail'=>json_encode($version, JSON_UNESCAPED_SLASHES)];
$checks[] = ['id'=>'version-build-status', 'ok'=>str_contains($buildStatus, $expectedVersion), 'detail'=>'BUILD_STATUS.md enthält aktuelle Version'];
$configuredStatus = (string)($version['status'] ?? '');
$checks[] = ['id'=>'build-status', 'ok'=>$configuredStatus !== '' && str_contains($buildStatus, 'Status: ' . $configuredStatus) && str_contains($buildStatus, 'Repository-Freigabe: Nein'), 'detail'=>$configuredStatus . ' ohne Repository-Freigabe'];
$checks[] = ['id'=>'required-index', 'ok'=>is_file($root . '/index.php'), 'detail'=>'index.php vorhanden'];
$checks[] = ['id'=>'required-controller', 'ok'=>is_file($root . '/app/Controllers/SecurityController.php'), 'detail'=>'SecurityController vorhanden'];
$checks[] = ['id'=>'required-migrations', 'ok'=>is_dir($root . '/database/migrations'), 'detail'=>'Migrationsverzeichnis vorhanden'];
$checks[] = ['id'=>'non-empty-inventory', 'ok'=>count($files) > 100, 'detail'=>count($files) . ' Dateien inventarisiert'];
$checks[] = ['id'=>'no-forbidden-files', 'ok'=>count($warnings) === 0, 'detail'=>count($warnings) === 0 ? 'Keine geheimen/temporären Dateien erkannt' : implode('; ', $warnings)];
$checks[] = ['id'=>'all-hashes-sha256', 'ok'=>count(array_filter($files, static fn(array $f): bool => preg_match('/^[a-f0-9]{64}$/', $f['sha256']) !== 1)) === 0, 'detail'=>'Alle Inventareinträge besitzen SHA-256'];

$manifestCore = [
    'schema'=>'dataform-package-manifest/v1',
    'product'=>'DataForm',
    'version'=>$expectedVersion,
    'build'=>$expectedBuild,
    'status'=>$configuredStatus,
    'predecessor'=>$previousBuild,
    'file_count'=>count($files),
    'total_bytes'=>array_sum(array_column($files, 'bytes')),
    'files'=>$files,
];
$canonical = json_encode($manifestCore, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
$manifest = $manifestCore + ['manifest_sha256'=>hash('sha256', $canonical ?: '')];
file_put_contents(__DIR__ . '/PACKAGE_MANIFEST.json', json_encode($manifest, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . PHP_EOL);

$passed = count(array_filter($checks, static fn(array $c): bool => $c['ok']));
$total = count($checks);
$report = [
    'schema'=>'dataform-package-report/v1',
    'build'=>$expectedVersion,
    'status'=>$passed === $total ? 'passed' : 'failed',
    'passed'=>$passed,
    'failed'=>$total-$passed,
    'total'=>$total,
    'manifest_sha256'=>$manifest['manifest_sha256'],
    'file_count'=>$manifest['file_count'],
    'total_bytes'=>$manifest['total_bytes'],
    'warnings'=>$warnings,
    'checks'=>$checks,
    'generated_at'=>gmdate('c'),
];
file_put_contents(__DIR__ . '/PACKAGE_REPORT.json', json_encode($report, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . PHP_EOL);
$lines = ['# ' . $expectedVersion . ' – Paketprüfbericht','', '- Status: ' . strtoupper($report['status']), '- Bestanden: ' . $passed . '/' . $total, '- Dateien: ' . $report['file_count'], '- Gesamtgröße: ' . $report['total_bytes'] . ' Byte', '- Manifest-SHA-256: `' . $report['manifest_sha256'] . '`', '', '| Prüfung | Ergebnis | Detail |', '|---|---:|---|'];
foreach ($checks as $check) {
    $lines[] = '| `' . $check['id'] . '` | ' . ($check['ok'] ? 'PASS' : 'FAIL') . ' | ' . str_replace('|', '\\|', (string)$check['detail']) . ' |';
}
file_put_contents(__DIR__ . '/PACKAGE_REPORT.md', implode(PHP_EOL, $lines) . PHP_EOL);
fwrite(STDOUT, json_encode(['status'=>$report['status'],'passed'=>$passed,'total'=>$total,'files'=>$report['file_count'],'manifest_sha256'=>$report['manifest_sha256']], JSON_UNESCAPED_SLASHES) . PHP_EOL);
if ($passed !== $total) {
    foreach ($checks as $check) {
        if (!$check['ok']) {
            fwrite(STDOUT, '[FAIL] ' . $check['id'] . ': ' . (string)$check['detail'] . PHP_EOL);
        }
    }
}
exit($passed === $total ? 0 : 1);
