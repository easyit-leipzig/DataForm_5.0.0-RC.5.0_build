<?php
declare(strict_types=1);
namespace EasyDidak\Core;
use PDO;
use RuntimeException;
use Throwable;
final class TransactionManager
{
    private int $depth = 0;
    private int $savepointCounter = 0;
    public function __construct(private readonly PDO $pdo, private readonly int $maxRetries = 3, private readonly int $timeoutSeconds = 30, private readonly bool $savepointsEnabled = true) {}
    public static function fromConfig(?PDO $pdo = null): self
    {
        return new self($pdo ?? Database::connection(), max(0,(int)Config::get('database.transaction_retry',3)), max(1,(int)Config::get('database.transaction_timeout',30)), (bool)Config::get('database.savepoints',true));
    }
    public function run(callable $operation): mixed
    {
        $attempt=0;
        while(true){
            $attempt++;
            try{return $this->runOnce($operation,$attempt);}catch(Throwable $error){
                if($this->depth!==0 || $attempt>($this->maxRetries+1) || !DeadlockRetry::isRetryable($error)) throw $error;
                usleep(DeadlockRetry::delayMicroseconds($attempt));
            }
        }
    }
    private function runOnce(callable $operation,int $attempt): mixed
    {
        $outermost=$this->depth===0; $savepoint=null;
        if($outermost){if(!$this->pdo->beginTransaction()) throw new RuntimeException('Transaktion konnte nicht gestartet werden.');}
        elseif($this->savepointsEnabled){$savepoint='df_sp_'.(++$this->savepointCounter);$this->pdo->exec('SAVEPOINT '.$savepoint);}
        $this->depth++; $scope=new TransactionScope($this->depth,$savepoint,$attempt,microtime(true));
        try{
            $result=$operation($this->pdo,$scope);
            if($scope->elapsedSeconds()>$this->timeoutSeconds) throw new RuntimeException('Transaktionszeitlimit überschritten.');
            $this->depth--;
            if($outermost){if(!$this->pdo->commit()) throw new RuntimeException('Transaktion konnte nicht bestätigt werden.');}
            elseif($savepoint!==null){$this->pdo->exec('RELEASE SAVEPOINT '.$savepoint);}
            return $result;
        }catch(Throwable $error){
            $this->depth--;
            try{
                if($outermost && $this->pdo->inTransaction()) $this->pdo->rollBack();
                elseif($savepoint!==null){$this->pdo->exec('ROLLBACK TO SAVEPOINT '.$savepoint);$this->pdo->exec('RELEASE SAVEPOINT '.$savepoint);}
            }catch(Throwable $rollbackError){Logger::error('Rollback fehlgeschlagen',['exception'=>$rollbackError->getMessage()]);}
            throw $error;
        }
    }
    public function depth(): int { return $this->depth; }
}
