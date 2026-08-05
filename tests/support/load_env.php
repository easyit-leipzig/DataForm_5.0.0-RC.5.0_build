<?php
declare(strict_types=1);

/** Lädt einfache KEY=VALUE-Dateien, ohne bereits gesetzte Umgebungsvariablen zu überschreiben. */
function dataformLoadEnvFile(string $file): array
{
    $loaded = [];
    if (!is_file($file) || !is_readable($file)) {
        return $loaded;
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return $loaded;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (!preg_match('/^[A-Z_][A-Z0-9_]*$/', $key)) {
            continue;
        }
        if ((str_starts_with($value, '"') && str_ends_with($value, '"')) || (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
            $value = substr($value, 1, -1);
        }
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $loaded[] = $key;
        }
    }
    return $loaded;
}

function dataformEnv(string $primary, ?string $fallback = null, string $default = ''): string
{
    $value = getenv($primary);
    if ($value !== false && $value !== '') {
        return (string)$value;
    }
    if ($fallback !== null) {
        $value = getenv($fallback);
        if ($value !== false && $value !== '') {
            return (string)$value;
        }
    }
    return $default;
}
