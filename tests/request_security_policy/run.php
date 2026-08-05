<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
require $root . '/autoload.php';

use EasyDidak\Core\Config;
use EasyDidak\Core\RequestSecurityPolicy;

Config::load($root);
$checks = [];
$add = static function (string $id, bool $ok, string $detail = '') use (&$checks): void {
    $checks[] = ['id' => $id, 'ok' => $ok, 'detail' => $detail];
};

$allowed = RequestSecurityPolicy::allowedMethods();
$add('default-methods', $allowed === ['GET', 'POST', 'HEAD'], implode(',', $allowed));
$add('get-allowed', RequestSecurityPolicy::violation('GET', 0) === null);
$add('post-allowed', RequestSecurityPolicy::violation('POST', 1024) === null);
$add('head-allowed', RequestSecurityPolicy::violation('HEAD', 0) === null);
$trace = RequestSecurityPolicy::violation('TRACE', 0);
$add('trace-blocked', is_array($trace) && ($trace['status'] ?? 0) === 405);
$connect = RequestSecurityPolicy::violation('CONNECT', 0);
$add('connect-blocked', is_array($connect) && ($connect['status'] ?? 0) === 405);
$limit = RequestSecurityPolicy::maximumBodyBytes();
$add('body-limit-bounded', $limit === 10485760, (string)$limit);
$add('body-at-limit-allowed', RequestSecurityPolicy::violation('POST', $limit) === null);
$large = RequestSecurityPolicy::violation('POST', $limit + 1);
$add('oversized-body-blocked', is_array($large) && ($large['status'] ?? 0) === 413);
$index = (string)file_get_contents($root . '/index.php');
$add('policy-before-session', strpos($index, 'RequestSecurityPolicy::enforce();') < strpos($index, 'Session::start();'));
$security = (string)file_get_contents($root . '/config/security.php');
$add('config-keys-present', str_contains($security, 'allowed_http_methods') && str_contains($security, 'request_max_body_bytes'));
$env = (string)file_get_contents($root . '/.env.example');
$add('env-example-present', str_contains($env, 'ALLOWED_HTTP_METHODS=') && str_contains($env, 'REQUEST_MAX_BODY_BYTES='));

$passed = count(array_filter($checks, static fn(array $c): bool => $c['ok']));
$total = count($checks);
$result = [
    'schema' => 'dataform-request-security-policy/v1',
    'build' => '5.0.0-RC.5.build.0122',
    'status' => $passed === $total ? 'passed' : 'failed',
    'request_security_valid' => $passed === $total,
    'passed' => $passed,
    'failed' => $total - $passed,
    'total' => $total,
    'checks' => $checks,
    'generated_at' => gmdate('c'),
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);
file_put_contents(__DIR__ . '/RESULTS.md', "# HTTP-Anfragesicherheit Build 0084\n\n- Status: **" . strtoupper($result['status']) . "**\n- Bestanden: **{$passed}/{$total}**\n");
echo json_encode(['status' => $result['status'], 'passed' => $passed, 'total' => $total]) . PHP_EOL;
exit($passed === $total ? 0 : 1);
