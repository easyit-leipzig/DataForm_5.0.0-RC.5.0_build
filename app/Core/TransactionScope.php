<?php
declare(strict_types=1);
namespace EasyDidak\Core;
final class TransactionScope
{
    public function __construct(public readonly int $depth, public readonly ?string $savepoint, public readonly int $attempt, public readonly float $startedAt) {}
    public function elapsedSeconds(): float { return max(0.0, microtime(true) - $this->startedAt); }
}
