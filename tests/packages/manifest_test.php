<?php
declare(strict_types=1);

use EasyDidak\Modules\DataForm\PackageManifest;

require dirname(__DIR__, 2) . '/autoload.php';

$payload = [
    'form' => ['name' => 'Test', 'table_name' => 'demo'],
    'table' => ['name' => 'demo', 'create_sql' => 'CREATE TABLE demo(id INT)'],
    'fields' => [],
    'relations' => [],
    'dependencies' => ['tables'=>[], 'forms'=>[], 'relations'=>[], 'cycles'=>[]],
];

$package = PackageManifest::finalize($payload, 'import');

$expectedPayload = PackageManifest::checksum($package['payload']);
$expectedManifest = PackageManifest::checksum($package['manifest']);

$checks = [
    'schema' => ($package['manifest']['schema'] ?? '') === 'easyDidak.package-manifest',
    'schema_version' => ($package['manifest']['schema_version'] ?? '') === '2.0',
    'payload_checksum' => hash_equals($package['integrity']['payload_sha256'], $expectedPayload),
    'manifest_checksum' => hash_equals($package['integrity']['manifest_sha256'], $expectedManifest),
];

$tampered = $package['payload'];
$tampered['form']['name'] = 'Manipuliert';
$checks['tampering_detected'] = !hash_equals(
    $package['integrity']['payload_sha256'],
    PackageManifest::checksum($tampered)
);

$failed = array_filter($checks, static fn(bool $ok): bool => !$ok);
foreach ($checks as $name => $ok) {
    echo '[' . ($ok ? 'PASS' : 'FAIL') . '] ' . $name . PHP_EOL;
}
exit($failed ? 1 : 0);
