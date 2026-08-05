<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');
$forbiddenDirs = ['.git', '.svn', 'node_modules', '__pycache__'];
$forbiddenNames = ['.env', '.DS_Store', 'Thumbs.db'];
$forbiddenSuffixes = ['.log', '.tmp', '.temp', '.bak', '.old', '.orig', '.swp', '.swo', '~', '.pem', '.key', '.p12', '.pfx'];
$violations = [];
$scanned = 0;

$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);
foreach ($it as $file) {
    $path = $file->getPathname();
    $relative = str_replace('\\', '/', substr($path, strlen($root) + 1));
    $parts = explode('/', $relative);
    foreach ($parts as $part) {
        if (in_array($part, $forbiddenDirs, true)) {
            $violations[] = ['path' => $relative, 'reason' => 'forbidden-directory'];
            continue 2;
        }
    }
    if (!$file->isFile()) {
        continue;
    }
    $scanned++;
    $name = $file->getFilename();
    if (in_array($name, $forbiddenNames, true)) {
        $violations[] = ['path' => $relative, 'reason' => 'forbidden-file'];
        continue;
    }
    foreach ($forbiddenSuffixes as $suffix) {
        if (str_ends_with(strtolower($name), strtolower($suffix))) {
            $violations[] = ['path' => $relative, 'reason' => 'forbidden-suffix:' . $suffix];
            break;
        }
    }
}

$checks = [
    ['id' => 'build-bound', 'ok' => $build === '5.0.0-RC.5.build.0122', 'detail' => $build],
    ['id' => 'no-real-env', 'ok' => !is_file($root . '/.env'), 'detail' => '.env muss fehlen; .env.example ist erlaubt'],
    ['id' => 'no-private-key', 'ok' => count(array_filter($violations, static fn($v) => str_contains($v['reason'], '.key') || str_contains($v['reason'], '.pem') || str_contains($v['reason'], '.p12') || str_contains($v['reason'], '.pfx'))) === 0, 'detail' => 'keine privaten Schlüsseldateien'],
    ['id' => 'no-runtime-log', 'ok' => count(array_filter($violations, static fn($v) => str_contains($v['reason'], '.log'))) === 0, 'detail' => 'keine *.log-Dateien'],
    ['id' => 'no-temp-backup', 'ok' => count(array_filter($violations, static fn($v) => preg_match('/\.(tmp|temp|bak|old|orig|swp|swo)|~$/i', $v['path']) === 1)) === 0, 'detail' => 'keine temporären/Backup-Dateien'],
    ['id' => 'no-dev-dirs', 'ok' => count(array_filter($violations, static fn($v) => $v['reason'] === 'forbidden-directory')) === 0, 'detail' => 'keine .git/.svn/node_modules/__pycache__'],
    ['id' => 'package-clean', 'ok' => count($violations) === 0, 'detail' => count($violations) . ' Verstöße'],
];
$failed = count(array_filter($checks, static fn($c) => !$c['ok']));
$result = [
    'schema' => 'dataform.distribution-hygiene/v1',
    'build' => $build,
    'distribution_hygiene_valid' => $failed === 0,
    'scanned_files' => $scanned,
    'passed' => count($checks) - $failed,
    'failed' => $failed,
    'checks' => $checks,
    'violations' => $violations,
    'generated_at' => gmdate('c'),
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);
$md = "# Distributionshygiene {$build}\n\n- Status: **" . ($failed === 0 ? 'PASS' : 'FAIL') . "**\n- Geprüfte Dateien: **{$scanned}**\n- Bestanden: **{$result['passed']}/" . count($checks) . "**\n- Verstöße: **" . count($violations) . "**\n\n| Prüfung | Status | Detail |\n|---|---|---|\n";
foreach ($checks as $c) {
    $md .= '| `' . $c['id'] . '` | ' . ($c['ok'] ? 'PASS' : 'FAIL') . ' | ' . str_replace('|', '\\|', $c['detail']) . " |\n";
}
if ($violations) {
    $md .= "\n## Verstöße\n\n";
    foreach ($violations as $v) $md .= '- `' . $v['path'] . '` – ' . $v['reason'] . "\n";
}
file_put_contents(__DIR__ . '/RESULTS.md', $md);
echo json_encode(['status' => $failed === 0 ? 'passed' : 'failed', 'passed' => $result['passed'], 'failed' => $failed, 'scanned_files' => $scanned], JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($failed === 0 ? 0 : 1);
