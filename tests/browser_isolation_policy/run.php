<?php
declare(strict_types=1);

use EasyDidak\Core\BrowserIsolationPolicy;
use EasyDidak\Core\Config;

$root = dirname(__DIR__, 2);
require $root . '/autoload.php';
Config::load($root);

$checks = [];
$add = static function (string $id, bool $ok, string $detail = '') use (&$checks): void {
    $checks[] = ['id' => $id, 'ok' => $ok, 'detail' => $detail];
};

$headers = BrowserIsolationPolicy::headers();
$add('coop-default-safe', ($headers['Cross-Origin-Opener-Policy'] ?? '') === 'same-origin-allow-popups', (string)($headers['Cross-Origin-Opener-Policy'] ?? ''));
$add('corp-default-safe', ($headers['Cross-Origin-Resource-Policy'] ?? '') === 'same-origin', (string)($headers['Cross-Origin-Resource-Policy'] ?? ''));
$add('origin-agent-cluster', ($headers['Origin-Agent-Cluster'] ?? '') === '?1');
$add('cross-domain-policy-disabled', ($headers['X-Permitted-Cross-Domain-Policies'] ?? '') === 'none');
$add('four-headers-emitted', count($headers) === 4, (string)count($headers));
$add('index-policy-before-session', strpos((string)file_get_contents($root . '/index.php'), 'BrowserIsolationPolicy::enforce();') < strpos((string)file_get_contents($root . '/index.php'), 'Session::start();'));
$htaccess = (string)file_get_contents($root . '/.htaccess');
$add('apache-coop-header', str_contains($htaccess, 'Cross-Origin-Opener-Policy'));
$add('apache-corp-header', str_contains($htaccess, 'Cross-Origin-Resource-Policy'));
$add('apache-origin-cluster-header', str_contains($htaccess, 'Origin-Agent-Cluster'));
$add('apache-cross-domain-disabled', str_contains($htaccess, 'X-Permitted-Cross-Domain-Policies'));
$security = (string)file_get_contents($root . '/config/security.php');
$add('configurable-opener-policy', str_contains($security, 'CROSS_ORIGIN_OPENER_POLICY'));
$add('configurable-resource-policy', str_contains($security, 'CROSS_ORIGIN_RESOURCE_POLICY'));

$passed = count(array_filter($checks, static fn(array $c): bool => $c['ok']));
$total = count($checks);
$result = [
    'build' => '5.0.0-RC.5.build.0122',
    'generated_at' => gmdate('c'),
    'browser_isolation_valid' => $passed === $total,
    'passed' => $passed,
    'total' => $total,
    'checks' => $checks,
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
$lines = ['# Browser-Isolationsrichtlinie Build 0084', '', '- Status: **' . ($result['browser_isolation_valid'] ? 'PASS' : 'FAIL') . '**', '- Bestanden: **' . $passed . '/' . $total . '**', '', '| Prüfung | Ergebnis | Detail |', '|---|---:|---|'];
foreach ($checks as $c) {
    $lines[] = '| `' . $c['id'] . '` | ' . ($c['ok'] ? 'PASS' : 'FAIL') . ' | ' . str_replace('|', '\\|', (string)$c['detail']) . ' |';
}
file_put_contents(__DIR__ . '/RESULTS.md', implode("\n", $lines) . "\n");
exit($result['browser_isolation_valid'] ? 0 : 1);
