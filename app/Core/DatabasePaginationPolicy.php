<?php
declare(strict_types=1);
namespace EasyDidak\Core;
use InvalidArgumentException;
final class DatabasePaginationPolicy
{
    /** @return array{limit:int,offset:int,page:int,page_size:int} */
    public static function normalize(int $page, int $pageSize, int $maxPageSize = 500, int $maxOffset = 1000000): array
    {
        if ($page < 1) throw new InvalidArgumentException('Seitennummer muss mindestens 1 sein.');
        if ($pageSize < 1) throw new InvalidArgumentException('Seitengröße muss mindestens 1 sein.');
        if ($maxPageSize < 1 || $maxPageSize > 10000) throw new InvalidArgumentException('Ungültige maximale Seitengröße.');
        if ($maxOffset < 0 || $maxOffset > 100000000) throw new InvalidArgumentException('Ungültiger maximaler Offset.');
        if ($pageSize > $maxPageSize) throw new InvalidArgumentException('Seitengröße überschreitet das Maximum.');
        $offset = ($page - 1) * $pageSize;
        if ($offset > $maxOffset) throw new InvalidArgumentException('Offset überschreitet das Maximum.');
        return ['limit'=>$pageSize,'offset'=>$offset,'page'=>$page,'page_size'=>$pageSize];
    }
    public static function requireStableOrder(string $orderBy): string
    {
        $orderBy = trim($orderBy);
        if ($orderBy === '' || strlen($orderBy) > 256 || preg_match('/[;\x00-\x1F\x7F]/', $orderBy)) {
            throw new InvalidArgumentException('Ungültige Sortierung.');
        }
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_.]*(?:\s+(?:ASC|DESC))?(?:\s*,\s*[A-Za-z_][A-Za-z0-9_.]*(?:\s+(?:ASC|DESC))?)*$/i', $orderBy)) {
            throw new InvalidArgumentException('Sortierung enthält unzulässige Bestandteile.');
        }
        return $orderBy;
    }
}
