<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$currentBuild = (string)($version['version'] ?? '');
$indexFile = $root . '/ACTIVE_BUILD_DOCUMENTS.json';
$checks = [];
$add = static function (string $id, bool $ok, string $detail = '') use (&$checks): void {
    $checks[] = ['id' => $id, 'status' => $ok ? 'PASS' : 'FAIL', 'detail' => $detail];
};

$add('index-present', is_file($indexFile), 'ACTIVE_BUILD_DOCUMENTS.json');
$data = null;
if (is_file($indexFile)) {
    $raw = file_get_contents($indexFile);
    $data = is_string($raw) ? json_decode($raw, true) : null;
}
$add('index-valid-json', is_array($data), is_array($data) ? 'gültiges JSON' : 'ungültiges JSON');
$add('index-build', is_array($data) && ($data['build'] ?? '') === $currentBuild, (string)($data['build'] ?? 'fehlt'));
$add('index-status', is_array($data) && ($data['status'] ?? '') === 'WORK-BUILD', (string)($data['status'] ?? 'fehlt'));

$documents = is_array($data) ? ($data['documents'] ?? null) : null;
$add('document-map-present', is_array($documents) && count($documents) >= 8, is_array($documents) ? count($documents) . ' Einträge' : 'fehlt');
$missing = [];
$unsafe = [];
$duplicates = [];
if (is_array($documents)) {
    $seen = [];
    foreach ($documents as $role => $path) {
        $path = str_replace('\\', '/', (string)$path);
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '../')) {
            $unsafe[] = (string)$role;
            continue;
        }
        if (isset($seen[$path])) { $duplicates[] = $path; }
        $seen[$path] = true;
        if (!is_file($root . '/' . $path)) { $missing[] = $path; }
    }
}
$add('paths-safe', $unsafe === [], $unsafe === [] ? 'nur relative sichere Pfade' : implode(', ', $unsafe));
$add('documents-exist', $missing === [], $missing === [] ? 'alle Dokumente vorhanden' : implode(', ', $missing));
$add('paths-unique', $duplicates === [], $duplicates === [] ? 'eindeutige Zuordnung' : implode(', ', array_unique($duplicates)));

$failed = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'FAIL'));
$result = [
    'schema' => 'dataform.active-documentation-index-result/v1',
    'generated_at' => gmdate('c'),
    'build' => $currentBuild,
    'active_documentation_consistent' => $failed === 0,
    'passed' => count($checks) - $failed,
    'failed' => $failed,
    'checks' => $checks,
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
$md = "# Aktiver Dokumentationsindex {$currentBuild}\n\n- Konsistent: **" . ($failed === 0 ? 'JA' : 'NEIN') . "**\n- Bestanden: **{$result['passed']}**\n- Fehlgeschlagen: **{$failed}**\n\n| Prüfung | Status | Detail |\n|---|---|---|\n";
foreach ($checks as $check) {
    $md .= '| ' . $check['id'] . ' | ' . $check['status'] . ' | ' . str_replace('|', '\\|', (string)$check['detail']) . " |\n";
}
file_put_contents(__DIR__ . '/RESULTS.md', $md);
echo json_encode(['status' => $failed === 0 ? 'passed' : 'failed', 'passed' => $result['passed'], 'failed' => $failed], JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($failed === 0 ? 0 : 1);
