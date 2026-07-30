<?php
declare(strict_types=1);

namespace EasyDidak\Services;

use EasyDidak\Core\Config;
use RuntimeException;

final class SystemRequirements
{
    public function __construct(private readonly string $root)
    {
    }

    /** @return array{summary:array<string,int>,checks:list<array<string,mixed>>,features:array<string,bool>} */
    public function run(): array
    {
        $checks = [];
        $add = static function (
            string $area,
            string $label,
            string $level,
            bool $ok,
            string $actual,
            string $solution = ''
        ) use (&$checks): void {
            $checks[] = compact('area', 'label', 'level', 'ok', 'actual', 'solution');
        };

        $add('PHP', 'PHP-Version', 'required', version_compare(PHP_VERSION, '8.2.0', '>='), PHP_VERSION, 'PHP 8.2 oder neuer installieren; Referenzversion ist PHP 8.4.');
        $this->extension($add, 'PDO', 'pdo', true, 'PDO in php.ini aktivieren.');
        $this->extension($add, 'MariaDB/MySQL-Treiber', 'pdo_mysql', true, 'extension=pdo_mysql in php.ini aktivieren und Apache neu starten.');
        $this->extension($add, 'ZIP-Unterstützung', 'zip', true, 'extension=zip in php.ini aktivieren und Apache neu starten. Der Windows-Build besitzt zusätzlich einen PowerShell-Fallback.');
        $this->extension($add, 'Dateityperkennung', 'fileinfo', true, 'extension=fileinfo in php.ini aktivieren.');
        $this->extension($add, 'OpenSSL', 'openssl', true, 'extension=openssl in php.ini aktivieren.');
        $this->extension($add, 'Multibyte-Zeichenketten', 'mbstring', false, 'extension=mbstring in php.ini aktivieren.');
        $this->extension($add, 'Grafikunterstützung', 'gd', false, 'extension=gd in php.ini aktivieren, wenn Bildfunktionen verwendet werden.');
        $this->extension($add, 'JSON', 'json', true, 'Eine PHP-Installation mit JSON-Unterstützung verwenden.');

        foreach (['storage', 'storage/logs', 'storage/cache', 'storage/help-doc-history', 'storage/packages', 'storage/package-imports', 'dist'] as $directory) {
            $path = $this->root . '/' . $directory;
            if (!is_dir($path)) {
                @mkdir($path, 0775, true);
            }
            $ok = is_dir($path) && is_writable($path);
            $add('Dateisystem', $directory, 'required', $ok, $ok ? 'beschreibbar' : 'fehlt oder nicht beschreibbar', 'Dem Apache-/PHP-Benutzer Schreibrechte auf dieses Verzeichnis geben.');
        }

        $uploadMax = $this->iniBytes((string)ini_get('upload_max_filesize'));
        $postMax = $this->iniBytes((string)ini_get('post_max_size'));
        $requiredUpload = (int)(int)Config::env('PACKAGE_MAX_UPLOAD_BYTES', 10_485_760);
        $add('PHP-Konfiguration', 'upload_max_filesize', 'required', $uploadMax >= $requiredUpload, $this->formatBytes($uploadMax), 'upload_max_filesize auf mindestens ' . $this->formatBytes($requiredUpload) . ' setzen.');
        $add('PHP-Konfiguration', 'post_max_size', 'required', $postMax >= $requiredUpload, $this->formatBytes($postMax), 'post_max_size auf mindestens ' . $this->formatBytes($requiredUpload) . ' setzen.');
        $add('PHP-Konfiguration', 'Dateiuploads', 'required', filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOL), (string)ini_get('file_uploads'), 'file_uploads=On setzen.');
        $add('PHP-Konfiguration', 'Arbeitsspeicher', 'warning', $this->iniBytes((string)ini_get('memory_limit')) >= 134_217_728 || (string)ini_get('memory_limit') === '-1', (string)ini_get('memory_limit'), 'memory_limit auf mindestens 128M setzen.');

        $environment = (string)Config::get('app.environment', 'production');
        $debug = (bool)Config::get('app.debug', false);
        $add('Sicherheit', 'Produktionsmodus', 'warning', $environment !== 'production' || !$debug, 'APP_ENV=' . $environment . ', APP_DEBUG=' . ($debug ? 'true' : 'false'), 'Für Veröffentlichungen APP_ENV=production und APP_DEBUG=false verwenden.');
        $https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off');
        $add('Sicherheit', 'HTTPS', 'warning', $environment !== 'production' || $https, $https ? 'aktiv' : 'nicht erkannt', 'Produktive Installationen über HTTPS bereitstellen.');

        $summary = ['bestanden' => 0, 'warnungen' => 0, 'fehler' => 0];
        foreach ($checks as &$check) {
            $check['status'] = $check['ok'] ? 'bestanden' : ($check['level'] === 'required' ? 'fehler' : 'warnung');
            if ($check['status'] === 'bestanden') {
                $summary['bestanden']++;
            } elseif ($check['status'] === 'warnung') {
                $summary['warnungen']++;
            } else {
                $summary['fehler']++;
            }
        }
        unset($check);

        return [
            'summary' => $summary,
            'checks' => $checks,
            'features' => [
                'database' => extension_loaded('pdo') && extension_loaded('pdo_mysql'),
                'package_upload' => extension_loaded('fileinfo') && filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOL),
                'zip_build' => class_exists(\ZipArchive::class),
                'crypto' => extension_loaded('openssl'),
            ],
        ];
    }

    public static function requireExtension(string $extension, string $feature): void
    {
        if (!extension_loaded($extension)) {
            throw new RuntimeException(
                $feature . ' ist nicht verfügbar, weil die PHP-Erweiterung ext-' . $extension . ' fehlt. '
                . 'Aktivieren Sie extension=' . $extension . ' in der verwendeten php.ini und starten Sie Apache neu.'
            );
        }
    }

    /** @param callable(string,string,string,bool,string,string):void $add */
    private function extension(callable $add, string $label, string $extension, bool $required, string $solution): void
    {
        $loaded = extension_loaded($extension);
        $version = $loaded ? (phpversion($extension) ?: 'aktiv') : 'nicht geladen';
        $add('PHP-Erweiterungen', $label . ' (ext-' . $extension . ')', $required ? 'required' : 'warning', $loaded, (string)$version, $solution);
    }

    private function iniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return $value === '-1' ? PHP_INT_MAX : 0;
        }
        $unit = strtolower(substr($value, -1));
        $number = (float)$value;
        return match ($unit) {
            'g' => (int)($number * 1024 * 1024 * 1024),
            'm' => (int)($number * 1024 * 1024),
            'k' => (int)($number * 1024),
            default => (int)$number,
        };
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes === PHP_INT_MAX) {
            return 'unbegrenzt';
        }
        return number_format($bytes / 1_048_576, 1, ',', '.') . ' MiB';
    }
}
