<?php
declare(strict_types=1);
namespace EasyDidak\Core;
use PDOException;
use Throwable;
final class DeadlockRetry
{
    private const MYSQL_RETRY_CODES = [1205, 1213];
    private const SQL_STATES = ['40001', '40P01'];
    public static function isRetryable(Throwable $error): bool
    {
        if (!$error instanceof PDOException) return false;
        $sqlState = strtoupper((string)$error->getCode());
        if (in_array($sqlState, self::SQL_STATES, true)) return true;
        $driverCode = (int)($error->errorInfo[1] ?? 0);
        return in_array($driverCode, self::MYSQL_RETRY_CODES, true);
    }
    public static function delayMicroseconds(int $attempt): int
    {
        $attempt = max(1, min($attempt, 8));
        return min(500000, 10000 * (2 ** ($attempt - 1)));
    }
}
