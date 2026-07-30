<?php
declare(strict_types=1);

namespace EasyDidak\Services;

use EasyDidak\Core\Config;

final class RuntimeCompatibility
{
    public function __construct(private readonly string $root)
    {
    }

    /** @return array<string,mixed> */
    public function profile(): array
    {
        $serverSoftware = (string)($_SERVER['SERVER_SOFTWARE'] ?? 'CLI/unbekannt');
        $isApache = stripos($serverSoftware, 'Apache') !== false;
        $rewriteKnown = function_exists('apache_get_modules');
        $rewrite = $rewriteKnown ? in_array('mod_rewrite', apache_get_modules(), true) : null;
        $https = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
        $sessionPath = (string)ini_get('session.save_path');

        return [
            'generated_at' => date(DATE_ATOM),
            'application' => [
                'name' => (string)Config::get('app.name', 'DataForm'),
                'version' => (string)Config::get('app.version', 'unbekannt'),
                'environment' => (string)Config::get('app.environment', 'unbekannt'),
                'debug' => (bool)Config::get('app.debug', false),
            ],
            'php' => [
                'version' => PHP_VERSION,
                'sapi' => PHP_SAPI,
                'ini' => php_ini_loaded_file() ?: null,
                'architecture' => PHP_INT_SIZE * 8,
                'extensions' => array_values(array_intersect(
                    ['pdo', 'pdo_mysql', 'zip', 'fileinfo', 'openssl', 'mbstring', 'gd', 'json'],
                    get_loaded_extensions()
                )),
            ],
            'webserver' => [
                'software' => $serverSoftware,
                'apache_detected' => $isApache,
                'mod_rewrite' => $rewrite,
                'https' => $https,
                'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? null,
            ],
            'limits' => [
                'memory_limit' => ini_get('memory_limit'),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
                'max_execution_time' => ini_get('max_execution_time'),
                'max_input_vars' => ini_get('max_input_vars'),
            ],
            'session' => [
                'save_path' => $sessionPath,
                'save_path_writable' => $sessionPath === '' || is_writable($sessionPath),
                'cookie_secure' => (bool)ini_get('session.cookie_secure'),
                'cookie_httponly' => (bool)ini_get('session.cookie_httponly'),
                'cookie_samesite' => ini_get('session.cookie_samesite'),
            ],
            'filesystem' => $this->filesystemStatus(),
        ];
    }

    /** @return array<string,array{exists:bool,writable:bool}> */
    private function filesystemStatus(): array
    {
        $result = [];
        foreach (['storage', 'storage/logs', 'storage/cache', 'storage/packages', 'storage/package-imports', 'dist'] as $relative) {
            $path = $this->root . '/' . $relative;
            $result[$relative] = ['exists' => is_dir($path), 'writable' => is_dir($path) && is_writable($path)];
        }
        return $result;
    }
}
