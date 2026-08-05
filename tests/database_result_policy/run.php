<?php
declare(strict_types=1);

use EasyDidak\Core\DatabaseResultPolicy;

require dirname(__DIR__, 2) . '/autoload.php';

$checks = [];
$add = static function (string $name, bool $ok, string $detail = '') use (&$checks): void {
    $checks[] = ['name' => $name, 'status' => $ok ? 'PASS' : 'FAIL', 'detail' => $detail];
};
$throws = static function (array $rows, int $maxRows = 10000, int $maxColumns = 256, int $maxStringBytes = 1048576, int $maxTotalBytes = 16777216): bool {
    try { DatabaseResultPolicy::normalize($rows, $maxRows, $maxColumns, $maxStringBytes, $maxTotalBytes); return false; }
    catch (InvalidArgumentException) { return true; }
};

$valid = [['id' => 1, 'name' => 'Ada', 'active' => true, 'note' => null]];
$add('valid-result', DatabaseResultPolicy::normalize($valid) === $valid);
$add('empty-result', DatabaseResultPolicy::normalize([]) === []);
$add('numeric-columns', DatabaseResultPolicy::normalize([[0 => 1, 1 => 'x']]) === [[0 => 1, 1 => 'x']]);
$add('reject-too-many-rows', $throws([[1], [2]], 1));
$add('reject-too-many-columns', $throws([[1, 2]], 10, 1));
$add('reject-inconsistent-columns', $throws([['id' => 1], ['id' => 2, 'name' => 'x']]));
$add('reject-invalid-column-name', $throws([["bad\nname" => 1]]));
$add('reject-duplicate-casefolded-columns', $throws([['Name' => 'a', 'name' => 'b']]));
$add('reject-object-value', $throws([['x' => new stdClass()]]));
$add('reject-array-value', $throws([['x' => ['nested']]]));
$add('reject-nul-string', $throws([['x' => "a\0b"]]));
$add('reject-large-field', $throws([['x' => 'abcd']], 10, 10, 3));
$add('reject-large-total', $throws([['a' => 'abc', 'b' => 'def']], 10, 10, 10, 5));
$add('reject-nonnumeric-row-index', $throws(['row' => ['id' => 1]]));

$failed = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'FAIL'));
$out = [
    'build' => '5.0.0-RC.5.build.0122',
    'database_result_policy_valid' => $failed === 0,
    'passed' => count($checks) - $failed,
    'failed' => $failed,
    'total' => count($checks),
    'checks' => $checks,
    'generated_at' => gmdate('c'),
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
$md = "# Database-Result-Policy – Build 0122\n\n";
foreach ($checks as $c) $md .= '- ' . ($c['status'] === 'PASS' ? '✅' : '❌') . ' ' . $c['name'] . "\n";
file_put_contents(__DIR__ . '/RESULTS.md', $md);
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($failed ? 1 : 0);
