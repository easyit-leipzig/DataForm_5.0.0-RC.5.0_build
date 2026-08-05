<?php
declare(strict_types=1);
namespace EasyDidak\Core;
use InvalidArgumentException;

final class DatabaseSchemaPolicy
{
    private const DEFAULT_TYPES = [
        'TINYINT','SMALLINT','MEDIUMINT','INT','INTEGER','BIGINT','DECIMAL','NUMERIC',
        'FLOAT','DOUBLE','BOOLEAN','BOOL','CHAR','VARCHAR','BINARY','VARBINARY',
        'TEXT','MEDIUMTEXT','LONGTEXT','BLOB','MEDIUMBLOB','LONGBLOB',
        'DATE','DATETIME','TIMESTAMP','TIME','YEAR','JSON'
    ];

    /** @param array<string,array<string,mixed>> $columns
     *  @return array{table:string,columns:array<string,array<string,mixed>>}
     */
    public static function normalizeTable(string $table, array $columns, int $maxColumns = 256): array
    {
        $table = DatabaseIdentifierPolicy::normalize($table);
        if ($maxColumns < 1 || $maxColumns > 1024) throw new InvalidArgumentException('Ungültige maximale Spaltenanzahl.');
        if ($columns === [] || count($columns) > $maxColumns) throw new InvalidArgumentException('Ungültige Spaltenanzahl.');
        $out=[];
        foreach ($columns as $name=>$definition) {
            if (!is_string($name) || !is_array($definition)) throw new InvalidArgumentException('Ungültige Spaltendefinition.');
            $normalizedName=DatabaseIdentifierPolicy::normalize($name);
            $key=strtolower($normalizedName);
            if (isset($out[$key])) throw new InvalidArgumentException('Doppelter Spaltenname.');
            $out[$key]=self::normalizeColumn($normalizedName,$definition);
        }
        return ['table'=>$table,'columns'=>$out];
    }

    /** @param array<string,mixed> $definition
     *  @return array<string,mixed>
     */
    public static function normalizeColumn(string $name, array $definition): array
    {
        $name=DatabaseIdentifierPolicy::normalize($name);
        $type=strtoupper(trim((string)($definition['type'] ?? '')));
        if (!in_array($type,self::DEFAULT_TYPES,true)) throw new InvalidArgumentException('Nicht freigegebener Spaltentyp.');
        $nullable=(bool)($definition['nullable'] ?? false);
        $unsigned=(bool)($definition['unsigned'] ?? false);
        if ($unsigned && !in_array($type,['TINYINT','SMALLINT','MEDIUMINT','INT','INTEGER','BIGINT','DECIMAL','NUMERIC','FLOAT','DOUBLE'],true)) {
            throw new InvalidArgumentException('UNSIGNED ist für diesen Typ unzulässig.');
        }
        $length=$definition['length'] ?? null;
        if ($length !== null) {
            if (!is_int($length) || $length < 1 || $length > 65535) throw new InvalidArgumentException('Ungültige Spaltenlänge.');
            if (!in_array($type,['CHAR','VARCHAR','BINARY','VARBINARY'],true)) throw new InvalidArgumentException('Länge ist für diesen Typ unzulässig.');
        } elseif (in_array($type,['CHAR','VARCHAR','BINARY','VARBINARY'],true)) {
            throw new InvalidArgumentException('Spaltenlänge fehlt.');
        }
        $precision=$definition['precision'] ?? null; $scale=$definition['scale'] ?? null;
        if ($precision !== null || $scale !== null) {
            if (!in_array($type,['DECIMAL','NUMERIC'],true) || !is_int($precision) || $precision < 1 || $precision > 65 || !is_int($scale) || $scale < 0 || $scale > 30 || $scale > $precision) {
                throw new InvalidArgumentException('Ungültige Präzision oder Skalierung.');
            }
        }
        return array_filter(['name'=>$name,'type'=>$type,'nullable'=>$nullable,'unsigned'=>$unsigned,'length'=>$length,'precision'=>$precision,'scale'=>$scale],fn($v)=>$v!==null);
    }
}
