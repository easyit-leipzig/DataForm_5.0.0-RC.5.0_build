<?php
declare(strict_types=1);
namespace EasyDidak\Core;
use InvalidArgumentException;

final class DatabaseMigrationPolicy
{
    public static function normalizeId(string $id): string
    {
        $id = trim($id);
        if ($id === '' || strlen($id) > 160 || preg_match('/[\x00-\x1F\x7F]/', $id)) {
            throw new InvalidArgumentException('Ungültige Migrationskennung.');
        }
        if (!preg_match('/^\d{8}_\d{4}_[a-z0-9]+(?:_[a-z0-9]+)*$/', $id)) {
            throw new InvalidArgumentException('Migrationskennung entspricht nicht dem erlaubten Format.');
        }
        return $id;
    }

    public static function normalizeFilename(string $filename): string
    {
        $filename = basename(trim($filename));
        if (!str_ends_with($filename, '.migration.php')) {
            throw new InvalidArgumentException('Nicht freigegebener Migrationstyp.');
        }
        self::normalizeId(substr($filename, 0, -strlen('.migration.php')));
        return $filename;
    }

    public static function checksum(string $contents): string
    {
        if ($contents === '' || strlen($contents) > 4 * 1024 * 1024 || str_contains($contents, "\0")) {
            throw new InvalidArgumentException('Ungültiger Migrationsinhalt.');
        }
        return hash('sha256', str_replace(["\r\n", "\r"], "\n", $contents));
    }

    /** @param list<array{id:string,checksum:string}> $migrations */
    public static function validatePlan(array $migrations, int $maxMigrations = 1000): array
    {
        if ($migrations === [] || count($migrations) > $maxMigrations) throw new InvalidArgumentException('Ungültige Migrationsanzahl.');
        $seen=[]; $last=''; $out=[];
        foreach ($migrations as $migration) {
            if (!is_array($migration)) throw new InvalidArgumentException('Ungültiger Migrationseintrag.');
            $id=self::normalizeId((string)($migration['id'] ?? ''));
            $checksum=strtolower(trim((string)($migration['checksum'] ?? '')));
            if (!preg_match('/^[a-f0-9]{64}$/',$checksum)) throw new InvalidArgumentException('Ungültige Migrationsprüfsumme.');
            if (isset($seen[$id])) throw new InvalidArgumentException('Doppelte Migrationskennung.');
            if ($last !== '' && strcmp($id,$last) <= 0) throw new InvalidArgumentException('Migrationsplan ist nicht streng sortiert.');
            $seen[$id]=true; $last=$id; $out[]=['id'=>$id,'checksum'=>$checksum];
        }
        return $out;
    }
}
