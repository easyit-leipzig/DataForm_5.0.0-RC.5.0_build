<?php
declare(strict_types=1);
use EasyDidak\Core\DatabaseMigrationPolicy;
require dirname(__DIR__,2).'/autoload.php';
$checks=[]; $add=function(string $n,bool $ok)use(&$checks){$checks[]=['name'=>$n,'status'=>$ok?'PASS':'FAIL'];};
$throws=function(callable $f):bool{try{$f();return false;}catch(InvalidArgumentException){return true;}};
$id='20260803_1920_rc_5_build_0121_migration_policy';
$add('valid-id',DatabaseMigrationPolicy::normalizeId($id)===$id);
$add('valid-filename',DatabaseMigrationPolicy::normalizeFilename($id.'.migration.php')===$id.'.migration.php');
$hash=DatabaseMigrationPolicy::checksum("<?php\r\nreturn [];\r\n");
$add('checksum-format',(bool)preg_match('/^[a-f0-9]{64}$/',$hash));
$add('checksum-newline-normalization',$hash===DatabaseMigrationPolicy::checksum("<?php\nreturn [];\n"));
$plan=DatabaseMigrationPolicy::validatePlan([
 ['id'=>'20260803_1910_rc_5_build_0121_a','checksum'=>str_repeat('a',64)],
 ['id'=>'20260803_1920_rc_5_build_0121_b','checksum'=>str_repeat('b',64)],
]);
$add('valid-plan',count($plan)===2);
$add('reject-bad-id',$throws(fn()=>DatabaseMigrationPolicy::normalizeId('../evil')));
$add('reject-bad-filename',$throws(fn()=>DatabaseMigrationPolicy::normalizeFilename('x.sql')));
$add('reject-empty-content',$throws(fn()=>DatabaseMigrationPolicy::checksum('')));
$add('reject-nul-content',$throws(fn()=>DatabaseMigrationPolicy::checksum("x\0y")));
$add('reject-empty-plan',$throws(fn()=>DatabaseMigrationPolicy::validatePlan([])));
$add('reject-duplicate-id',$throws(fn()=>DatabaseMigrationPolicy::validatePlan([
 ['id'=>'20260803_1910_x','checksum'=>str_repeat('a',64)],['id'=>'20260803_1910_x','checksum'=>str_repeat('b',64)]
])));
$add('reject-unsorted-plan',$throws(fn()=>DatabaseMigrationPolicy::validatePlan([
 ['id'=>'20260803_1920_b','checksum'=>str_repeat('a',64)],['id'=>'20260803_1910_a','checksum'=>str_repeat('b',64)]
])));
$add('reject-bad-checksum',$throws(fn()=>DatabaseMigrationPolicy::validatePlan([['id'=>'20260803_1910_x','checksum'=>'bad']])));
$add('reject-too-many',$throws(fn()=>DatabaseMigrationPolicy::validatePlan([['id'=>'20260803_1910_x','checksum'=>str_repeat('a',64)]],0)));
$failed=count(array_filter($checks,fn($c)=>$c['status']==='FAIL'));
$out=['build'=>'5.0.0-RC.5.build.0122','database_migration_policy_valid'=>$failed===0,'passed'=>count($checks)-$failed,'failed'=>$failed,'total'=>count($checks),'checks'=>$checks,'generated_at'=>gmdate('c')];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL);
$md="# Database-Migration-Policy – Build 0122\n\n"; foreach($checks as $c)$md.='- '.($c['status']==='PASS'?'✅':'❌').' '.$c['name']."\n"; file_put_contents(__DIR__.'/RESULTS.md',$md);
echo json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL; exit($failed?1:0);
