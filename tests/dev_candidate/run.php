<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$checks = [];
$add = static function(string $id, bool $ok, string $detail) use (&$checks): void {
    $checks[] = ['id'=>$id, 'ok'=>$ok, 'detail'=>$detail];
};

$required = [
    'index.php', 'autoload.php', 'config/version.php', 'BUILD_STATUS.md',
    'database/migrations/migrate.php', 'tests/migration/run.php',
    'tests/sync_evidence_chain/run.php', 'tests/package_integrity/run.php',
];
foreach ($required as $file) {
    $add('required-' . str_replace(['/', '.'], '-', $file), is_file($root . '/' . $file), $file . ' vorhanden');
}

$migrations = glob($root . '/database/migrations/*.migration.php') ?: [];
sort($migrations);
$add('migration-count', count($migrations) >= 10, count($migrations) . ' PHP-Migrationen gefunden');
$add('release-persistence-migration', is_file($root . '/database/migrations/20260731_0410_rc_5_build_0041_release_persistence.migration.php'), 'Persistenzmigration vorhanden');
$add('four-eyes-migration', is_file($root . '/database/migrations/20260731_0500_rc_5_build_0042_four_eyes.migration.php'), 'Vier-Augen-Migration vorhanden');

$versionOk = ($version['version'] ?? '') === '5.0.0-RC.5.build.0044' && ($version['build'] ?? 0) === 44;
$add('version-consistency', $versionOk, json_encode($version, JSON_UNESCAPED_SLASHES));
$status = file_get_contents($root . '/BUILD_STATUS.md') ?: '';
$add('work-channel', str_contains($status, 'Status: WORK-BUILD') && str_contains($status, 'Repository-Freigabe: Nein'), 'WORK-Kanal ohne Repository-Freigabe');

$installDocs = ['INSTALLATION.md','UPGRADE.md','ROLLBACK.md','DEV_CANDIDATE_ACCEPTANCE.md'];
foreach ($installDocs as $doc) {
    $add('documentation-' . strtolower(str_replace(['.','_'], '-', $doc)), is_file($root . '/' . $doc), $doc . ' vorhanden');
}

$forbidden = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if (!$file->isFile()) continue;
    $relative = str_replace('\\','/',substr($file->getPathname(), strlen($root)+1));
    $ext = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
    if (in_array($ext, ['log','bak','tmp','swp'], true) || in_array(basename($relative), ['.env','.env.local','.env.production'], true)) $forbidden[] = $relative;
}
$add('clean-runtime-package', $forbidden === [], $forbidden === [] ? 'Keine Laufzeit-/Geheimdateien erkannt' : implode(', ', $forbidden));

$passed = count(array_filter($checks, static fn(array $c): bool => $c['ok']));
$total = count($checks);
$report = [
    'schema'=>'dataform-dev-candidate-readiness/v1',
    'build'=>'5.0.0-RC.5.build.0044',
    'status'=>$passed === $total ? 'passed' : 'failed',
    'passed'=>$passed,
    'failed'=>$total-$passed,
    'total'=>$total,
    'database_execution'=>'not-run-no-test-database-configured',
    'checks'=>$checks,
];
file_put_contents(__DIR__.'/RESULTS.json', json_encode($report, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).PHP_EOL);
$md="# DEV-Kandidatentest RC.5.build.0044\n\n- Status: **".strtoupper($report['status'])."**\n- Bestanden: **$passed von $total**\n- Datenbank-Lauf: nicht ausgeführt; dafür ist eine konfigurierte isolierte MySQL/MariaDB-Testdatenbank erforderlich.\n\n| Status | Prüfung | Detail |\n|---|---|---|\n";
foreach ($checks as $c) {
    $detail = str_replace('|','\\|',$c['detail']);
    $md .= '| '.($c['ok']?'PASS':'FAIL').' | '.$c['id'].' | '.$detail." |\n";
}
file_put_contents(__DIR__.'/RESULTS.md', $md);
exit($passed === $total ? 0 : 1);
