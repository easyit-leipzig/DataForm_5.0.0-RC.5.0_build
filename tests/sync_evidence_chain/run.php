<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$index = file_get_contents($root . '/index.php') ?: '';
$controller = file_get_contents($root . '/app/Controllers/SecurityController.php') ?: '';
$version = require $root . '/config/version.php';

$routes = [
    'GET /admin/security/password-actions/sync-acceptance.json' => 'passwordActionSynchronizationAcceptanceJson',
    'GET /admin/security/password-actions/sync-acceptance-checklist.json' => 'passwordActionSynchronizationAcceptanceChecklistJson',
    'GET /admin/security/password-actions/sync-consistency.json' => 'passwordActionSynchronizationConsistencyJson',
    'POST /admin/security/password-actions/sync-acceptance-approval' => 'updatePasswordActionSynchronizationAcceptanceApproval',
    'GET /admin/security/password-actions/sync-release-readiness.json' => 'passwordActionSynchronizationReleaseReadinessJson',
    'GET /admin/security/password-actions/sync-approval-matrix.json' => 'passwordActionSynchronizationApprovalMatrixJson',
    'GET /admin/security/password-actions/sync-acceptance-snapshot.json' => 'passwordActionSynchronizationAcceptanceSnapshotJson',
    'POST /admin/security/password-actions/sync-build-status-transition' => 'updatePasswordActionSynchronizationBuildStatus',
    'GET /admin/security/password-actions/sync-build-status-history.json' => 'passwordActionSynchronizationBuildStatusHistoryJson',
    'GET /admin/security/password-actions/sync-transition-report.json' => 'passwordActionSynchronizationTransitionReportJson',
    'POST /admin/security/password-actions/sync-repository-approval' => 'updatePasswordActionSynchronizationRepositoryApproval',
    'GET /admin/security/password-actions/sync-repository-approval-evidence.json' => 'passwordActionSynchronizationRepositoryApprovalEvidenceJson',
    'GET /admin/security/password-actions/sync-approval-chain.json' => 'passwordActionSynchronizationApprovalChainJson',
    'GET /admin/security/password-actions/sync-signature-manifest.json' => 'passwordActionSynchronizationSignatureManifestJson',
    'GET /admin/security/password-actions/sync-release-gate.json' => 'passwordActionSynchronizationReleaseGateJson',
    'GET /admin/security/password-actions/sync-approval-archive.json' => 'passwordActionSynchronizationApprovalArchiveJson',
    'GET /admin/security/password-actions/sync-build-comparison.json' => 'passwordActionSynchronizationBuildComparisonJson',
    'GET /admin/security/password-actions/sync-evidence-integrity-index.json' => 'passwordActionSynchronizationEvidenceIntegrityIndexJson',
    'GET /admin/security/password-actions/sync-evidence-chain-verification.json' => 'passwordActionSynchronizationEvidenceChainVerificationJson',
];

$checks = [];
foreach ($routes as $label => $method) {
    [$verb, $path] = explode(' ', $label, 2);
    $routeNeedle = '$router->' . strtolower($verb) . "('" . $path . "'";
    $checks[] = ['id'=>'route:' . $path, 'ok'=>str_contains($index, $routeNeedle), 'detail'=>$label];
    $checks[] = ['id'=>'method:' . $method, 'ok'=>preg_match('/public function\s+' . preg_quote($method, '/') . '\s*\(/', $controller) === 1, 'detail'=>$method];
}

$checks[] = ['id'=>'version', 'ok'=>preg_match('/^5\.0\.0-RC\.5\.build\.\d{4}$/', (string)($version['version'] ?? '')) === 1 && (int)($version['build'] ?? 0) >= 40, 'detail'=>json_encode($version)];
$checks[] = ['id'=>'status-sequence-forward', 'ok'=>str_contains($controller, "'WORK'=>['WORK','DEV']") && str_contains($controller, "'DEV'=>['WORK','DEV','RELEASE']"), 'detail'=>'WORK→DEV→RELEASE'];
$checks[] = ['id'=>'status-sequence-backward', 'ok'=>str_contains($controller, "'RELEASE'=>['DEV','RELEASE']"), 'detail'=>'RELEASE→DEV'];
$checks[] = ['id'=>'release-gate', 'ok'=>str_contains($controller, "'release_status'") && str_contains($controller, "'repository_approval'"), 'detail'=>'Release-Gate-Bedingungen'];
$checks[] = ['id'=>'csrf-approval', 'ok'=>preg_match('/function\s+updatePasswordActionSynchronizationAcceptanceApproval.*?verifyCsrf/s', $controller) === 1, 'detail'=>'CSRF Abnahme'];
$checks[] = ['id'=>'csrf-transition', 'ok'=>preg_match('/function\s+updatePasswordActionSynchronizationBuildStatus.*?verifyCsrf/s', $controller) === 1, 'detail'=>'CSRF Statuswechsel'];
$checks[] = ['id'=>'csrf-repository', 'ok'=>preg_match('/function\s+updatePasswordActionSynchronizationRepositoryApproval.*?verifyCsrf/s', $controller) === 1, 'detail'=>'CSRF Repository-Freigabe'];
$checks[] = ['id'=>'hash-manifest', 'ok'=>str_contains($controller, "hash('sha256'") && str_contains($controller, 'signature_manifest_sha256'), 'detail'=>'SHA-256 Signaturmanifest'];
$checks[] = ['id'=>'hash-archive-binding', 'ok'=>str_contains($controller, 'source_manifest_sha256') && str_contains($controller, 'archive_sha256'), 'detail'=>'Archivbindung'];
$checks[] = ['id'=>'integrity-index', 'ok'=>str_contains($controller, 'evidence-integrity-index/v1') && str_contains($controller, "'evidence_inventory'"), 'detail'=>'Integritätsindex'];
$checks[] = ['id'=>'four-eyes-review-release', 'ok'=>str_contains($controller, 'Prüfer und RELEASE-Freigebender müssen unterschiedliche Benutzer sein'), 'detail'=>'Vier-Augen-Prinzip Abnahme→RELEASE'];
$checks[] = ['id'=>'four-eyes-release-repository', 'ok'=>str_contains($controller, 'RELEASE-Freigebender und Repository-Freigebender müssen unterschiedliche Benutzer sein'), 'detail'=>'Vier-Augen-Prinzip RELEASE→Repository'];
$checks[] = ['id'=>'actor-binding', 'ok'=>str_contains($controller, "'reviewed_by_user_id'=>Auth::id()") && str_contains($controller, 'releaseActorUserId()'), 'detail'=>'Benutzerbindung der Freigaben'];

$passed = count(array_filter($checks, static fn(array $c): bool => $c['ok']));
$total = count($checks);
$result = [
    'build'=>(string)($version['version'] ?? ''),
    'status'=>$passed === $total ? 'passed' : 'failed',
    'passed'=>$passed,
    'failed'=>$total-$passed,
    'total'=>$total,
    'checks'=>$checks,
    'generated_at'=>gmdate('c'),
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . PHP_EOL);
$lines = [
    '# RC.5.build.0043 – E2E-Prüfprotokoll', '',
    '- Status: ' . strtoupper($result['status']),
    '- Bestanden: ' . $passed . '/' . $total,
    '- Fehlgeschlagen: ' . ($total-$passed), '',
    '| Prüfung | Ergebnis | Detail |', '|---|---:|---|'
];
foreach ($checks as $c) {
    $lines[] = '| `' . $c['id'] . '` | ' . ($c['ok'] ? 'PASS' : 'FAIL') . ' | ' . str_replace('|','\\|',(string)$c['detail']) . ' |';
}
file_put_contents(__DIR__ . '/RESULTS.md', implode(PHP_EOL, $lines) . PHP_EOL);
fwrite(STDOUT, json_encode(['status'=>$result['status'],'passed'=>$passed,'total'=>$total], JSON_UNESCAPED_SLASHES) . PHP_EOL);
exit($passed === $total ? 0 : 1);
