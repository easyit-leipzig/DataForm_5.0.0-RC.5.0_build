<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use InvalidArgumentException;

final class DatabaseParameterPolicy
{
    /**
     * @param array<int|string,mixed> $parameters
     * @return array<int|string,int|float|string|bool|null>
     */
    public static function normalize(array $parameters, int $maxCount = 500, int $maxStringBytes = 1048576): array
    {
        if ($maxCount < 1 || $maxCount > 10000) {
            throw new InvalidArgumentException('Ungültige maximale Parameteranzahl.');
        }
        if ($maxStringBytes < 1 || $maxStringBytes > 16777216) {
            throw new InvalidArgumentException('Ungültige maximale Parametergröße.');
        }
        if (count($parameters) > $maxCount) {
            throw new InvalidArgumentException('Zu viele SQL-Parameter.');
        }

        $hasInt = false;
        $hasString = false;
        $normalized = [];

        foreach ($parameters as $key => $value) {
            if (is_int($key)) {
                $hasInt = true;
                if ($key < 0) {
                    throw new InvalidArgumentException('Negative Positionsparameter sind nicht erlaubt.');
                }
            } else {
                $hasString = true;
                $name = ltrim($key, ':');
                if ($name === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,127}$/D', $name)) {
                    throw new InvalidArgumentException('Ungültiger benannter SQL-Parameter.');
                }
                $key = ':' . $name;
            }

            if ($hasInt && $hasString) {
                throw new InvalidArgumentException('Positions- und Namensparameter dürfen nicht gemischt werden.');
            }
            if (!is_null($value) && !is_scalar($value)) {
                throw new InvalidArgumentException('SQL-Parameter müssen skalar oder NULL sein.');
            }
            if (is_string($value)) {
                if (str_contains($value, "\0")) {
                    throw new InvalidArgumentException('NUL-Bytes in SQL-Parametern sind nicht erlaubt.');
                }
                if (strlen($value) > $maxStringBytes) {
                    throw new InvalidArgumentException('SQL-Parameter überschreitet die maximale Größe.');
                }
            }
            $normalized[$key] = $value;
        }

        if ($hasInt && $parameters !== []) {
            $keys = array_keys($parameters);
            $expected = range(0, count($parameters) - 1);
            if ($keys !== $expected) {
                throw new InvalidArgumentException('Positionsparameter müssen lückenlos bei 0 beginnen.');
            }
        }

        return $normalized;
    }
}
