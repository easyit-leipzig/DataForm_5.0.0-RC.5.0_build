<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$currentBuild = (string)($version['version'] ?? '');
$indexFile = $root . '/ACTIVE_BUILD_DOCUMENTS.json';
$lockFile = $root . '/ACTIVE_BUILD_DOCUMENTS.sha256.json';
$checks = [];
$add = static function (string $id, bool $ok, string $detail = '') use (&$checks): void {
    $checks[] = ['id' => $id, 'status' => $ok ? 'PASS' : 'FAIL', 'detail' => $detail];
};

$readJson = static function (string $file): ?array {
    if (!is_file($file)) { return null; }
    $raw = file_get_contents($file);
    if (!is_string($raw)) { return null; }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
};

$index = $readJson($indexFile);
$lock = $readJson($lockFile);
$add('lock-present', is_file($lockFile), 'ACTIVE_BUILD_DOCUMENTS.sha256.json');
$add('lock-valid-json', is_array($lock), is_array($lock) ? 'gültiges JSON' : 'ungültiges JSON');
$add('lock-build', is_array($lock) && ($lock['build'] ?? '') === $currentBuild, (string)($lock['build'] ?? 'fehlt'));
$add('lock-algorithm', is_array($lock) && ($lock['algorithm'] ?? '') === 'sha256', (string)($lock['algorithm'] ?? 'fehlt'));

$indexDocuments = is_array($index) && is_array($index['documents'] ?? null) ? $index['documents'] : null;
$lockedDocuments = is_array($lock) && is_array($lock['documents'] ?? null) ? $lock['documents'] : null;
$add('document-map-present', is_array($lockedDocuments) && count($lockedDocuments) >= 8, is_array($lockedDocuments) ? count($lockedDocuments) . ' Einträge' : 'fehlt');

$indexPaths = is_array($indexDocuments) ? array_values(array_map('strval', $indexDocuments)) : [];
$lockedPaths = is_array($lockedDocuments) ? array_keys($lockedDocuments) : [];
sort($indexPaths);
sort($lockedPaths);
$add('paths-match-index', $indexPaths !== [] && $indexPaths === $lockedPaths, count($lockedPaths) . ' gesperrte Pfade');

$invalidHashes = [];
$missing = [];
$mismatches = [];
if (is_array($lockedDocuments)) {
    foreach ($lockedDocuments as $path => $expectedHash) {
        $path = str_replace('\\', '/', (string)$path);
        $expectedHash = strtolower((string)$expectedHash);
        if (preg_match('/^[a-f0-9]{64}$/', $expectedHash) !== 1) {
            $invalidHashes[] = $path;
            continue;
        }
        $absolute = $root . '/' . $path;
        if (!is_file($absolute)) {
            $missing[] = $path;
            continue;
        }
        $actual = hash_file('sha256', $absolute);
        if (!is_string($actual) || !hash_equals($expectedHash, strtolower($actual))) {
            $mismatches[] = $path;
        }
    }
}
$add('hash-format', $invalidHashes === [], $invalidHashes === [] ? 'alle SHA-256-Werte gültig' : implode(', ', $invalidHashes));
$add('documents-present', $missing === [], $missing === [] ? 'alle gesperrten Dokumente vorhanden' : implode(', ', $missing));
$add('hashes-match', $mismatches === [], $mismatches === [] ? 'alle Dokumentinhalte unverändert' : implode(', ', $mismatches));

$failed = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'FAIL'));
$result = [
    'schema' => 'dataform.active-documentation-integrity-result/v1',
    'generated_at' => gmdate('c'),
    'build' => $currentBuild,
    'active_documentation_integrity_valid' => $failed === 0,
    'passed' => count($checks) - $failed,
    'failed' => $failed,
    'checks' => $checks,
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
$md = "# Integrität aktiver Dokumente {$currentBuild}\n\n- Integrität gültig: **" . ($failed === 0 ? 'JA' : 'NEIN') . "**\n- Bestanden: **{$result['passed']}**\n- Fehlgeschlagen: **{$failed}**\n\n| Prüfung | Status | Detail |\n|---|---|---|\n";
foreach ($checks as $check) {
    $md .= '| ' . $check['id'] . ' | ' . $check['status'] . ' | ' . str_replace('|', '\\|', (string)$check['detail']) . " |\n";
}
file_put_contents(__DIR__ . '/RESULTS.md', $md);
echo json_encode(['status' => $failed === 0 ? 'passed' : 'failed', 'passed' => $result['passed'], 'failed' => $failed], JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($failed === 0 ? 0 : 1);
