<?php
declare(strict_types=1);
namespace EasyDidak\Core;
use InvalidArgumentException;

final class DatabaseIdentifierPolicy
{
    public static function normalize(string $identifier, int $maxLength = 64): string
    {
        $identifier = trim($identifier);
        if ($maxLength < 1 || $maxLength > 128) {
            throw new InvalidArgumentException('Ungültige maximale Bezeichnerlänge.');
        }
        if ($identifier === '' || strlen($identifier) > $maxLength) {
            throw new InvalidArgumentException('Ungültige Bezeichnerlänge.');
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $identifier)) {
            throw new InvalidArgumentException('Steuerzeichen sind nicht zulässig.');
        }
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_$]*$/D', $identifier)) {
            throw new InvalidArgumentException('Ungültiger Datenbankbezeichner.');
        }
        return $identifier;
    }

    /** @param list<string> $parts */
    public static function qualify(array $parts, int $maxLength = 64): string
    {
        if ($parts === [] || count($parts) > 3) {
            throw new InvalidArgumentException('Ungültige Anzahl qualifizierter Bezeichner.');
        }
        return implode('.', array_map(fn($part) => self::quote(self::normalize((string)$part, $maxLength)), $parts));
    }

    public static function quote(string $identifier, int $maxLength = 64): string
    {
        $identifier = self::normalize($identifier, $maxLength);
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    /** @param list<string> $allowed */
    public static function requireAllowed(string $identifier, array $allowed, int $maxLength = 64): string
    {
        $identifier = self::normalize($identifier, $maxLength);
        $normalized = array_map(fn($item) => self::normalize((string)$item, $maxLength), $allowed);
        if (!in_array($identifier, $normalized, true)) {
            throw new InvalidArgumentException('Datenbankbezeichner ist nicht freigegeben.');
        }
        return $identifier;
    }
}
