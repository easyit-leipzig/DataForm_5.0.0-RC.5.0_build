<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
require $root . '/autoload.php';
use EasyDidak\Core\Config;
use EasyDidak\Core\ContentTypePolicy;
Config::load($root);
$checks = [];
$add = static function (string $id, bool $ok, string $detail = '') use (&$checks): void {
    $checks[] = ['id' => $id, 'ok' => $ok, 'detail' => $detail];
};
$add('get-without-body-allowed', ContentTypePolicy::violation('GET', 0, '') === null);
$add('empty-post-allowed', ContentTypePolicy::violation('POST', 0, '') === null);
$add('missing-type-rejected', (ContentTypePolicy::violation('POST', 5, '')['status'] ?? 0) === 415);
$add('urlencoded-allowed', ContentTypePolicy::violation('POST', 5, 'application/x-www-form-urlencoded') === null);
$add('json-with-charset-allowed', ContentTypePolicy::violation('POST', 5, 'application/json; charset=UTF-8') === null);
$add('multipart-boundary-allowed', ContentTypePolicy::violation('POST', 5, 'multipart/form-data; boundary=abc123') === null);
$add('multipart-without-boundary-rejected', (ContentTypePolicy::violation('POST', 5, 'multipart/form-data')['status'] ?? 0) === 400);
$add('text-plain-rejected', (ContentTypePolicy::violation('POST', 5, 'text/plain')['status'] ?? 0) === 415);
$add('allowed-types-safe', ContentTypePolicy::allowedMediaTypes() === ['application/x-www-form-urlencoded','multipart/form-data','application/json']);
$add('body-methods-safe', ContentTypePolicy::bodyMethods() === ['POST','PUT','PATCH']);
$index = (string)file_get_contents($root . '/index.php');
$add('policy-before-cors', strpos($index, 'ContentTypePolicy::enforce();') < strpos($index, 'CorsPolicy::enforce();'));
$add('class-present', is_file($root . '/app/Core/ContentTypePolicy.php'));
$total = count($checks);
$passed = count(array_filter($checks, static fn(array $c): bool => $c['ok']));
$result = [
    'schema' => 'dataform-content-type-policy/v1',
    'build' => '5.0.0-RC.5.build.0122',
    'content_type_policy_valid' => $passed === $total,
    'passed' => $passed,
    'total' => $total,
    'checks' => $checks,
    'generated_at' => gmdate('c'),
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
file_put_contents(__DIR__ . '/RESULTS.md', "# Content-Type-Richtlinie Build 0085\n\n- Status: **" . ($result['content_type_policy_valid'] ? 'PASS' : 'FAIL') . "**\n- Bestanden: **{$passed}/{$total}**\n");
exit($result['content_type_policy_valid'] ? 0 : 1);
