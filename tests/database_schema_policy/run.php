<?php
declare(strict_types=1);
use EasyDidak\Core\DatabaseSchemaPolicy;
require dirname(__DIR__,2).'/autoload.php';
$checks=[]; $add=function(string $n,bool $ok)use(&$checks){$checks[]=['name'=>$n,'status'=>$ok?'PASS':'FAIL'];};
$throws=function(callable $f):bool{try{$f();return false;}catch(InvalidArgumentException){return true;}};
$schema=DatabaseSchemaPolicy::normalizeTable('users',[
 'id'=>['type'=>'BIGINT','unsigned'=>true],
 'email'=>['type'=>'VARCHAR','length'=>255],
 'balance'=>['type'=>'DECIMAL','precision'=>12,'scale'=>2,'nullable'=>true],
]);
$add('normalize-table',$schema['table']==='users' && count($schema['columns'])===3);
$add('normalize-varchar',$schema['columns']['email']['length']===255);
$add('normalize-decimal',$schema['columns']['balance']['scale']===2);
$add('reject-empty-columns',$throws(fn()=>DatabaseSchemaPolicy::normalizeTable('x',[])));
$add('reject-too-many-columns',$throws(fn()=>DatabaseSchemaPolicy::normalizeTable('x',['a'=>['type'=>'INT'],'b'=>['type'=>'INT']],1)));
$add('reject-invalid-table',$throws(fn()=>DatabaseSchemaPolicy::normalizeTable('x;drop',['id'=>['type'=>'INT']])));
$add('reject-invalid-column',$throws(fn()=>DatabaseSchemaPolicy::normalizeTable('x',['1id'=>['type'=>'INT']])));
$add('reject-unknown-type',$throws(fn()=>DatabaseSchemaPolicy::normalizeColumn('x',['type'=>'EVIL'])));
$add('reject-missing-length',$throws(fn()=>DatabaseSchemaPolicy::normalizeColumn('x',['type'=>'VARCHAR'])));
$add('reject-length-on-int',$throws(fn()=>DatabaseSchemaPolicy::normalizeColumn('x',['type'=>'INT','length'=>10])));
$add('reject-invalid-length',$throws(fn()=>DatabaseSchemaPolicy::normalizeColumn('x',['type'=>'VARCHAR','length'=>0])));
$add('reject-unsigned-text',$throws(fn()=>DatabaseSchemaPolicy::normalizeColumn('x',['type'=>'TEXT','unsigned'=>true])));
$add('reject-invalid-decimal',$throws(fn()=>DatabaseSchemaPolicy::normalizeColumn('x',['type'=>'DECIMAL','precision'=>5,'scale'=>6])));
$add('reject-partial-decimal',$throws(fn()=>DatabaseSchemaPolicy::normalizeColumn('x',['type'=>'DECIMAL','precision'=>5])));
$failed=count(array_filter($checks,fn($c)=>$c['status']==='FAIL'));
$out=['build'=>'5.0.0-RC.5.build.0122','database_schema_policy_valid'=>$failed===0,'passed'=>count($checks)-$failed,'failed'=>$failed,'total'=>count($checks),'checks'=>$checks,'generated_at'=>gmdate('c')];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL);
$md="# Database-Schema-Policy – Build 0122

"; foreach($checks as $c)$md.='- '.($c['status']==='PASS'?'✅':'❌').' '.$c['name']."
"; file_put_contents(__DIR__.'/RESULTS.md',$md);
echo json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL; exit($failed?1:0);
