<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');
require_once $root . '/tests/support/load_env.php';
if (function_exists('dataform_load_env')) {
    dataform_load_env($root . '/.env.target');
}

$checks = [];
$add = static function (string $id, string $status, string $detail = '') use (&$checks): void {
    $checks[] = ['id'=>$id,'status'=>$status,'detail'=>$detail];
};

$required = [
    'tests/database_acceptance/FULL_RESULTS.json',
    'tests/database_acceptance_status/RESULTS.json',
    'tests/reproducible_build/BUILD_FINGERPRINT.json',
    'tests/package_integrity/PACKAGE_MANIFEST.json',
];
foreach ($required as $file) {
    $add('file:' . $file, is_file($root . '/' . $file) ? 'PASS' : 'FAIL');
}

$fullFile = $root . '/tests/database_acceptance/FULL_RESULTS.json';
$statusFile = $root . '/tests/database_acceptance_status/RESULTS.json';
$full = is_file($fullFile) ? json_decode((string)file_get_contents($fullFile), true) : null;
$status = is_file($statusFile) ? json_decode((string)file_get_contents($statusFile), true) : null;

$fullBuildOk = is_array($full) && ($full['build'] ?? '') === $build;
$add('database-result-build', $fullBuildOk ? 'PASS' : 'BLOCKED', is_array($full) ? (string)($full['build'] ?? '') : 'kein Ergebnis');
$fullComplete = is_array($full) && ($full['database_acceptance_complete'] ?? false) === true;
$add('database-acceptance-complete', $fullComplete ? 'PASS' : 'BLOCKED', $fullComplete ? 'vollständig' : 'Zielumgebungslauf steht aus');
$verified = is_array($status) && ($status['build'] ?? '') === $build && ($status['database_acceptance_verified'] ?? false) === true;
$add('database-acceptance-verified', $verified ? 'PASS' : 'BLOCKED', is_array($status) ? (string)($status['status'] ?? '') : 'kein Status');

$manifestFile = $root . '/tests/package_integrity/PACKAGE_MANIFEST.json';
$fingerprintFile = $root . '/tests/reproducible_build/BUILD_FINGERPRINT.json';
$manifestHash = is_file($manifestFile) ? hash_file('sha256', $manifestFile) : '';
$fingerprintHash = is_file($fingerprintFile) ? hash_file('sha256', $fingerprintFile) : '';
$add('manifest-sha256', preg_match('/^[a-f0-9]{64}$/', $manifestHash) === 1 ? 'PASS' : 'FAIL', $manifestHash);
$add('fingerprint-sha256', preg_match('/^[a-f0-9]{64}$/', $fingerprintHash) === 1 ? 'PASS' : 'FAIL', $fingerprintHash);

$schema = [
    'reference_database' => getenv('EASYDIDAK_TEST_DB_RC4REF') ?: 'dataform_rc5_test_rc4ref',
    'clean_database' => getenv('EASYDIDAK_TEST_DB_CLEAN') ?: 'dataform_rc5_test_clean',
    'demo_database' => getenv('EASYDIDAK_TEST_DB_DEMO') ?: 'dataform_rc5_test_demo',
    'upgrade_database' => getenv('EASYDIDAK_TEST_DB_UPGRADE') ?: 'dataform_rc5_test_upgrade',
];
foreach ($schema as $name => $database) {
    $safe = preg_match('/test/i', $database) === 1 && preg_match('/^[A-Za-z0-9_]+$/', $database) === 1;
    $add('safe-database:' . $name, $safe ? 'PASS' : 'FAIL', $database);
}

$passed = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'PASS'));
$failed = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'FAIL'));
$blocked = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'BLOCKED'));
$complete = $failed === 0 && $blocked === 0;
$result = [
    'schema'=>'dataform-installation-compare/v1',
    'executed_at'=>date(DATE_ATOM),
    'build'=>$build,
    'status'=>$complete ? 'PASSED' : ($failed > 0 ? 'FAILED' : 'BLOCKED'),
    'installation_compare_complete'=>$complete,
    'passed'=>$passed,
    'failed'=>$failed,
    'blocked'=>$blocked,
    'package_manifest_sha256'=>$manifestHash,
    'build_fingerprint_sha256'=>$fingerprintHash,
    'databases'=>$schema,
    'checks'=>$checks,
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) . PHP_EOL);
$md = "# Installationsvergleich {$build}\n\n- Status: **{$result['status']}**\n- Bestanden: **{$passed}**\n- Fehlgeschlagen: **{$failed}**\n- Blockiert: **{$blocked}**\n\n| Status | Prüfung | Detail |\n|---|---|---|\n";
foreach ($checks as $check) {
    $detail = str_replace(["\r","\n",'|'], [' ',' ','\\|'], (string)$check['detail']);
    $md .= "| {$check['status']} | `{$check['id']}` | {$detail} |\n";
}
file_put_contents(__DIR__ . '/RESULTS.md', $md);
echo json_encode(['status'=>$result['status'],'passed'=>$passed,'failed'=>$failed,'blocked'=>$blocked], JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($failed > 0 ? 1 : ($blocked > 0 ? 3 : 0));
