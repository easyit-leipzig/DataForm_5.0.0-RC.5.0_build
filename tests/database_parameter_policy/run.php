<?php
declare(strict_types=1);

use EasyDidak\Core\DatabaseParameterPolicy;

require dirname(__DIR__, 2) . '/autoload.php';

$checks = [];
$add = static function (string $name, bool $ok, string $detail = '') use (&$checks): void {
    $checks[] = ['name' => $name, 'status' => $ok ? 'PASS' : 'FAIL', 'detail' => $detail];
};
$throws = static function (array $params, int $maxCount = 500, int $maxStringBytes = 1048576): bool {
    try { DatabaseParameterPolicy::normalize($params, $maxCount, $maxStringBytes); return false; }
    catch (InvalidArgumentException) { return true; }
};

$add('empty-valid', DatabaseParameterPolicy::normalize([]) === []);
$add('positional-valid', DatabaseParameterPolicy::normalize([1, 'x', null]) === [1, 'x', null]);
$add('named-normalized', DatabaseParameterPolicy::normalize(['id' => 7, ':name' => 'Ada']) === [':id' => 7, ':name' => 'Ada']);
$add('bool-float-valid', DatabaseParameterPolicy::normalize(['ok' => true, 'ratio' => 1.5])[':ok'] === true);
$add('reject-too-many', $throws([1, 2], 1));
$add('reject-negative-index', $throws([-1 => 'x']));
$add('reject-gapped-positional', $throws([0 => 'a', 2 => 'b']));
$add('reject-mixed', $throws([0 => 'a', 'name' => 'b']));
$add('reject-invalid-name', $throws(['1name' => 'x']));
$add('reject-long-name', $throws([str_repeat('a', 129) => 'x']));
$add('reject-array-value', $throws(['x' => ['nested']]));
$add('reject-object-value', $throws(['x' => new stdClass()]));
$add('reject-nul-string', $throws(['x' => "a\0b"]));
$add('reject-large-string', $throws(['x' => 'abcd'], 500, 3));

$failed = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'FAIL'));
$out = [
    'build' => '5.0.0-RC.5.build.0122',
    'database_parameter_policy_valid' => $failed === 0,
    'passed' => count($checks) - $failed,
    'failed' => $failed,
    'total' => count($checks),
    'checks' => $checks,
    'generated_at' => gmdate('c'),
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
$md = "# Database-Parameter-Policy – Build 0122\n\n";
foreach ($checks as $c) $md .= '- ' . ($c['status'] === 'PASS' ? '✅' : '❌') . ' ' . $c['name'] . "\n";
file_put_contents(__DIR__ . '/RESULTS.md', $md);
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($failed ? 1 : 0);
