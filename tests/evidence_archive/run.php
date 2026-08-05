<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$sourceFiles = [
    'tests/system_requirements/RESULTS.json',
    'tests/production_readiness/RESULTS.json',
    'tests/browser_smoke/RESULTS.json',
    'tests/sync_evidence_chain/RESULTS.json',
    'tests/package_integrity/PACKAGE_REPORT.json',
    'tests/database_preflight/RESULTS.json',
    'tests/database_acceptance/RESULTS.json',
    'tests/database_acceptance/FULL_RESULTS.json',
    'tests/database_acceptance_status/RESULTS.json',
    'tests/evidence_seal/RESULTS.json',
    'tests/evidence_seal/EVIDENCE_SEAL.sha256',
    'tests/target_environment/RESULTS.json',
    'tests/work_completion_gate/RESULTS.json',
];
$stamp = date('Ymd_His');
$archiveRelative = 'tests/evidence_archive/archive/' . $stamp;
$archive = $root . '/' . $archiveRelative;
if (!is_dir($archive) && !mkdir($archive, 0775, true) && !is_dir($archive)) {
    fwrite(STDERR, "Archivverzeichnis konnte nicht erstellt werden.\n");
    exit(1);
}
$manifest = [
    'build' => '5.0.0-RC.5.build.0122',
    'created_at' => date(DATE_ATOM),
    'archive' => $archiveRelative,
    'files' => [],
];
foreach ($sourceFiles as $relative) {
    $source = $root . '/' . $relative;
    if (!is_file($source)) {
        $manifest['files'][] = ['source' => $relative, 'status' => 'MISSING'];
        continue;
    }
    $targetName = str_replace(['/', '\\'], '__', $relative);
    $target = $archive . '/' . $targetName;
    if (!copy($source, $target)) {
        $manifest['files'][] = ['source' => $relative, 'status' => 'COPY_FAILED'];
        continue;
    }
    $manifest['files'][] = [
        'source' => $relative,
        'archived_as' => $archiveRelative . '/' . $targetName,
        'status' => 'ARCHIVED',
        'sha256' => hash_file('sha256', $target),
        'bytes' => filesize($target),
    ];
}
$manifestFile = $archive . '/MANIFEST.json';
file_put_contents($manifestFile, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$manifestHash = hash_file('sha256', $manifestFile);
file_put_contents($archive . '/MANIFEST.sha256', $manifestHash . '  MANIFEST.json' . PHP_EOL);
file_put_contents(__DIR__ . '/LATEST_MANIFEST_SHA256.txt', $manifestHash . PHP_EOL);
file_put_contents(__DIR__ . '/LATEST_ARCHIVE.txt', $archiveRelative . "\n");
$failed = count(array_filter($manifest['files'], static fn(array $f): bool => $f['status'] === 'COPY_FAILED'));
echo "Nachweisarchiv erstellt: {$archiveRelative}\n";
echo "Archivierte/fehlende Dateien: " . count($manifest['files']) . ", Kopierfehler: {$failed}\n";
exit($failed > 0 ? 1 : 0);
