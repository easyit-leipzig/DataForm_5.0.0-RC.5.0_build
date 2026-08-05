<?php
declare(strict_types=1);
namespace EasyDidak\Core;
use InvalidArgumentException;
final class DatabaseQueryPolicy
{
    private const FORBIDDEN = ['LOAD DATA','INTO OUTFILE','INTO DUMPFILE','BENCHMARK(','SLEEP(','GET_LOCK(','RELEASE_LOCK('];
    public static function validate(string $sql, int $maxBytes = 1048576, bool $allowMultipleStatements = false): string
    {
        $sql = trim($sql);
        if ($sql === '' || strlen($sql) > $maxBytes) throw new InvalidArgumentException('Ungültige SQL-Länge.');
        if (preg_match('/[\x00]/', $sql)) throw new InvalidArgumentException('NUL-Byte in SQL.');
        $normalized = strtoupper(preg_replace('/\s+/', ' ', $sql) ?? $sql);
        foreach (self::FORBIDDEN as $token) if (str_contains($normalized, $token)) throw new InvalidArgumentException('Nicht freigegebene SQL-Operation.');
        if (!$allowMultipleStatements && self::hasMultipleStatements($sql)) throw new InvalidArgumentException('Mehrfachstatements sind nicht erlaubt.');
        return $sql;
    }
    public static function isReadOnly(string $sql): bool
    {
        $sql = ltrim(self::validate($sql));
        return (bool)preg_match('/^(SELECT|SHOW|DESCRIBE|DESC|EXPLAIN|WITH)\b/i', $sql);
    }
    private static function hasMultipleStatements(string $sql): bool
    {
        $single=false;$double=false;$backtick=false;$escaped=false;
        $len=strlen($sql);
        for($i=0;$i<$len;$i++){
            $c=$sql[$i];
            if($escaped){$escaped=false;continue;}
            if($c==='\\' && ($single||$double)){ $escaped=true; continue; }
            if(!$double&&!$backtick&&$c==="'"){$single=!$single;continue;}
            if(!$single&&!$backtick&&$c==='"'){$double=!$double;continue;}
            if(!$single&&!$double&&$c==='`'){$backtick=!$backtick;continue;}
            if(!$single&&!$double&&!$backtick&&$c===';'){
                if(trim(substr($sql,$i+1))!=='') return true;
            }
        }
        return false;
    }
}
