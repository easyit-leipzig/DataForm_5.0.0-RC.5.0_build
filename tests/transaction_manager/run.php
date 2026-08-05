<?php
declare(strict_types=1);
use EasyDidak\Core\DeadlockRetry;
use EasyDidak\Core\TransactionManager;
use EasyDidak\Core\TransactionScope;
require dirname(__DIR__,2).'/autoload.php';
final class TransactionTestPdo extends PDO
{
    public array $calls=[]; private bool $active=false;
    public function __construct(){}
    public function beginTransaction(): bool{$this->calls[]='BEGIN';return $this->active=true;}
    public function commit(): bool{$this->calls[]='COMMIT';$this->active=false;return true;}
    public function rollBack(): bool{$this->calls[]='ROLLBACK';$this->active=false;return true;}
    public function inTransaction(): bool{return $this->active;}
    public function exec(string $statement): int|false{$this->calls[]=$statement;return 0;}
}
$checks=[];$add=static function(string $name,bool $ok)use(&$checks):void{$checks[]=['name'=>$name,'status'=>$ok?'PASS':'FAIL'];};
$pdo=new TransactionTestPdo();$tm=new TransactionManager($pdo,0,30,true);$value=$tm->run(static fn(PDO $db,TransactionScope $scope)=>[$scope->depth,$scope->attempt]);$add('commit-success',$value===[1,1]&&$pdo->calls===['BEGIN','COMMIT']);
$pdo=new TransactionTestPdo();$tm=new TransactionManager($pdo,0,30,true);try{$tm->run(static function(){throw new RuntimeException('x');});}catch(RuntimeException){}$add('rollback-on-exception',$pdo->calls===['BEGIN','ROLLBACK']);
$pdo=new TransactionTestPdo();$tm=new TransactionManager($pdo,0,30,true);$tm->run(function(PDO $db,TransactionScope $outer)use($tm){return $tm->run(static fn(PDO $db2,TransactionScope $inner)=>$inner->savepoint);});$add('nested-savepoint',in_array('SAVEPOINT df_sp_1',$pdo->calls,true)&&in_array('RELEASE SAVEPOINT df_sp_1',$pdo->calls,true));
$pdo=new TransactionTestPdo();$tm=new TransactionManager($pdo,0,30,true);try{$tm->run(function()use($tm){$tm->run(static function(){throw new RuntimeException('nested');});});}catch(RuntimeException){}$add('nested-rollback',in_array('ROLLBACK TO SAVEPOINT df_sp_1',$pdo->calls,true)&&end($pdo->calls)==='ROLLBACK');
$deadlock=new \PDOException('deadlock',40001);$add('sqlstate-retryable',DeadlockRetry::isRetryable($deadlock));$add('ordinary-not-retryable',!DeadlockRetry::isRetryable(new RuntimeException('x')));$add('backoff-bounded',DeadlockRetry::delayMicroseconds(1)===10000&&DeadlockRetry::delayMicroseconds(20)<=500000);
$pdo=new TransactionTestPdo();$tm=new TransactionManager($pdo,1,30,true);$attempts=0;$result=$tm->run(function()use(&$attempts){$attempts++;if($attempts===1)throw new \PDOException('deadlock',40001);return 'ok';});$add('deadlock-retry',$result==='ok'&&$attempts===2);
$pdo=new TransactionTestPdo();$tm=new TransactionManager($pdo,0,1,true);try{$tm->run(static function(){usleep(1100000);return true;});$timedOut=false;}catch(RuntimeException $e){$timedOut=str_contains($e->getMessage(),'zeitlimit');}$add('timeout-rollback',$timedOut&&in_array('ROLLBACK',$pdo->calls,true));
$root=dirname(__DIR__,2);$db=(string)file_get_contents($root.'/config/database.php');$add('config-present',str_contains($db,'transaction_retry')&&str_contains($db,'transaction_timeout')&&str_contains($db,'savepoints'));$add('classes-present',is_file($root.'/app/Core/TransactionManager.php')&&is_file($root.'/app/Core/TransactionScope.php')&&is_file($root.'/app/Core/DeadlockRetry.php'));
$failed=count(array_filter($checks,static fn(array $c):bool=>$c['status']==='FAIL'));$out=['build'=>'5.0.0-RC.5.build.0122','transaction_manager_valid'=>$failed===0,'passed'=>count($checks)-$failed,'failed'=>$failed,'total'=>count($checks),'checks'=>$checks,'generated_at'=>gmdate('c')];file_put_contents(__DIR__.'/RESULTS.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL);$md="# TransactionManager – Build 0113\n\n";foreach($checks as $c){$md.='- '.($c['status']==='PASS'?'✅':'❌').' '.$c['name']."\n";}file_put_contents(__DIR__.'/RESULTS.md',$md);echo json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;exit($failed===0?0:1);
