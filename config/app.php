<?php
declare(strict_types=1);

use EasyDidak\Core\Config;

$release = require __DIR__ . '/version.php';

return [
    'name' => Config::env('APP_NAME', (string)$release['product']),
    'version' => Config::env('APP_VERSION', (string)$release['version']),
    'revision' => Config::env('APP_REVISION', (string)$release['revision']),
    'build_date' => Config::env('APP_BUILD_DATE', (string)$release['build_date']),
    'release_status' => (string)$release['status'],
    'phase' => (int)$release['phase'],
    'environment' => Config::env('APP_ENV', 'development'),
    'debug' => filter_var(Config::env('APP_DEBUG', 'true'), FILTER_VALIDATE_BOOL),
    'base_url' => Config::env('APP_URL', ''),
    'timezone' => Config::env('APP_TIMEZONE', 'Europe/Berlin'),
    'locale' => Config::env('APP_LOCALE', 'de_DE'),
];
