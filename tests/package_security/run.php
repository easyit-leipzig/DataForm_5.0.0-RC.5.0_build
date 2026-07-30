<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/autoload.php';

use EasyDidak\Modules\DataForm\PackageManifest;
use EasyDidak\Modules\DataForm\PackageSecurityPolicy;

require __DIR__ . '/build_fixtures.php';

$passed = 0;
$failed = 0;
$results = [];
$test = static function (string $name, callable $callback, bool $mustFail = false) use (&$passed, &$failed, &$results): void {
    try {
        $callback();
        if ($mustFail) {
            throw new RuntimeException('Manipulation wurde nicht zurückgewiesen.');
        }
        $passed++;
        $results[] = ['status' => 'PASS', 'test' => $name, 'detail' => ''];
    } catch (Throwable $e) {
        if ($mustFail) {
            $passed++;
            $results[] = ['status' => 'PASS', 'test' => $name, 'detail' => $e->getMessage()];
            return;
        }
        $failed++;
        $results[] = ['status' => 'FAIL', 'test' => $name, 'detail' => $e->getMessage()];
    }
};

$payload = [
    'form' => ['name' => 'phase20_demo', 'table_name' => 'phase20_demo'],
    'fields' => [['column_name' => 'title']],
    'table' => ['name' => 'phase20_demo', 'create_sql' => 'CREATE TABLE `phase20_demo` (`id` INT PRIMARY KEY) ENGINE=InnoDB'],
    'dependencies' => ['tables' => []],
    'relations' => [],
    'seed_data' => [],
];
$valid = PackageManifest::finalize($payload, 'import');

$test('Gültiges Manifest akzeptiert', static function () use ($valid): void { PackageSecurityPolicy::validateEnvelopeStructure($valid); PackageSecurityPolicy::verifyEnvelopeChecksums($valid); });
$test('Manipulierter Hash wird blockiert', static function () use ($valid): void { $x=$valid; $x['payload']['form']['name']='veraendert'; PackageSecurityPolicy::verifyEnvelopeChecksums($x); }, true);
$test('Gültige CREATE-TABLE-Anweisung akzeptiert', static fn() => PackageSecurityPolicy::validateCreateTableSql($payload['table']['create_sql'], 'phase20_demo'));
$test('Mehrfachanweisung wird blockiert', static fn() => PackageSecurityPolicy::validateCreateTableSql($payload['table']['create_sql'] . '; DROP TABLE users', 'phase20_demo'), true);
$test('Falsches CREATE-TABLE-Ziel wird blockiert', static fn() => PackageSecurityPolicy::validateCreateTableSql(str_replace('phase20_demo', 'users', $payload['table']['create_sql']), 'phase20_demo'), true);
$test('Standalone-Paket wird blockiert', static fn() => PackageSecurityPolicy::validateEnvelopeStructure(PackageManifest::finalize($payload, 'standalone')), true);
$test('Unbekannter Umschlagschlüssel wird blockiert', static function () use ($valid): void { $x=$valid; $x['evil']='x'; PackageSecurityPolicy::validateEnvelopeStructure($x); }, true);
$test('Zu viele Seed-Datensätze werden blockiert', static function () use ($payload): void { $x=$payload; $x['seed_data']=array_fill(0, PackageSecurityPolicy::DEFAULT_MAX_SEED_ROWS + 1, ['id'=>1]); PackageSecurityPolicy::validateEnvelopeStructure(PackageManifest::finalize($x, 'import')); }, true);
$test('Falsche Erweiterung wird blockiert', static fn() => PackageSecurityPolicy::validateUploadMetadata(['error'=>UPLOAD_ERR_OK,'name'=>'package.txt','size'=>100], 1024), true);
$test('Übergroßer Upload wird blockiert', static fn() => PackageSecurityPolicy::validateUploadMetadata(['error'=>UPLOAD_ERR_OK,'name'=>'package.php','size'=>2*1024*1024], 1024*1024), true);
$test('Falscher Dateikopf wird blockiert', static fn() => PackageSecurityPolicy::validateInstallerContainer("PNG data"), true);

$out = ['executed_at'=>date(DATE_ATOM),'php_version'=>PHP_VERSION,'passed'=>$passed,'failed'=>$failed,'results'=>$results];
file_put_contents(__DIR__.'/RESULTS.json', json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
$md="# Phase 20 – Paket-Sicherheitstest\n\n- Bestanden: **{$passed}**\n- Fehlgeschlagen: **{$failed}**\n\n| Status | Prüfung | Detail |\n|---|---|---|\n";
foreach ($results as $r) $md.='| '.$r['status'].' | '.str_replace('|','\\|',$r['test']).' | '.str_replace(["\n",'|'],[' ','\\|'],$r['detail'])." |\n";
file_put_contents(__DIR__.'/RESULTS.md',$md);
echo $md;
exit($failed === 0 ? 0 : 1);
