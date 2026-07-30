<?php
declare(strict_types=1);

namespace EasyDidak\Services;

use EasyDidak\Core\Config;

final class ReleaseReadiness
{
    public function __construct(private readonly string $root)
    {
    }

    /** @return array{summary: array<string,int>, checks: list<array<string,string>>} */
    public function run(): array
    {
        $checks = [];
        $add = static function (string $area, string $label, bool $ok, string $detail) use (&$checks): void {
            $checks[] = [
                'area' => $area,
                'label' => $label,
                'status' => $ok ? 'bestanden' : 'offen',
                'detail' => $detail,
            ];
        };

        $version = (string)Config::get('app.version', 'unbekannt');
        $add('Release', 'Zentrale Versionsdatei', is_file($this->root . '/config/version.php'), $version);
        $add('Release', 'RC-Vorbereitungskennung', str_contains($version, 'RC.5.0'), 'Erwartet wird eine RC.5.0-Vorbereitungskennung.');

        foreach (['storage', 'storage/logs', 'storage/cache', 'storage/help-doc-history', 'storage/packages'] as $dir) {
            $path = $this->root . '/' . $dir;
            if (!is_dir($path)) {
                @mkdir($path, 0775, true);
            }
            $add('Dateisystem', $dir, is_dir($path) && is_writable($path), is_dir($path) ? (is_writable($path) ? 'beschreibbar' : 'nicht beschreibbar') : 'fehlt');
        }

        foreach (['README.md', 'config/app.php', 'config/database.php', 'database/schema.sql', 'index.php'] as $file) {
            $add('Paket', $file, is_file($this->root . '/' . $file), is_file($this->root . '/' . $file) ? 'vorhanden' : 'fehlt');
        }

        $index = @file_get_contents($this->root . '/index.php') ?: '';
        preg_match_all('/\$router->(get|post)\(\s*[\'\"]([^\'\"]+)[\'\"]/', $index, $matches, PREG_SET_ORDER);
        $routeKeys = [];
        foreach ($matches as $match) {
            $routeKeys[] = strtoupper($match[1]) . ' ' . $match[2];
        }
        $duplicates = array_diff_assoc($routeKeys, array_unique($routeKeys));
        $add('Routing', 'Registrierte Routen', count($routeKeys) >= 20, count($routeKeys) . ' Routen erkannt');
        $add('Routing', 'Keine doppelten Methoden/Pfade', $duplicates === [], $duplicates === [] ? 'keine Dubletten' : implode(', ', array_unique($duplicates)));

        $phpFiles = $this->phpFiles();
        $hardcoded = [];
        foreach ($phpFiles as $file) {
            $content = @file_get_contents($file) ?: '';
            if (preg_match('~http://localhost|/DataForm_4\.0\.0|[A-Z]:\\\\xampp\\\\htdocs~i', $content)) {
                $hardcoded[] = str_replace($this->root . '/', '', $file);
            }
        }
        $add('Konfiguration', 'Keine festen Installationspfade in PHP', $hardcoded === [], $hardcoded === [] ? 'keine gefunden' : implode(', ', $hardcoded));

        $requiredDocs = ['README.md', 'PHASE_17_KONSOLIDIERUNG_RC_VORBEREITUNG.md', 'RC_5_0_CHECKLISTE.md'];
        foreach ($requiredDocs as $doc) {
            $add('Dokumentation', $doc, is_file($this->root . '/' . $doc), is_file($this->root . '/' . $doc) ? 'vorhanden' : 'fehlt');
        }

        $summary = ['bestanden' => 0, 'offen' => 0];
        foreach ($checks as $check) {
            $summary[$check['status']]++;
        }

        return ['summary' => $summary, 'checks' => $checks];
    }

    /** @return list<string> */
    private function phpFiles(): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
                $files[] = $file->getPathname();
            }
        }
        return $files;
    }
}
