<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\Config;
use EasyDidak\Core\View;
use EasyDidak\Services\DocumentationHelp;
use EasyDidak\Services\ReleaseReadiness;
use EasyDidak\Services\SystemRequirements;
use EasyDidak\Services\RuntimeCompatibility;

final class SystemCheckController
{
    public function index(): void
    {
        $root = dirname(__DIR__, 2);
        $releaseReport = (new ReleaseReadiness($root))->run();
        $systemReport = (new SystemRequirements($root))->run();
        $runtimeProfile = (new RuntimeCompatibility($root))->profile();
        $help = new DocumentationHelp($root);

        View::render('admin/system-check/index', [
            'title' => 'Systemdiagnose und RC-Bereitschaft',
            'releaseReport' => $releaseReport,
            'systemReport' => $systemReport,
            'version' => (string)Config::get('app.version', 'unbekannt'),
            'phpIni' => php_ini_loaded_file() ?: 'keine php.ini geladen',
            'sapi' => PHP_SAPI,
            'runtimeProfile' => $runtimeProfile,
            'helpItems' => [
                $help->excerpt('PHASE_23_SYSTEMVORAUSSETZUNGEN_DIAGNOSECENTER.md', 'Ziel', 'Diagnosecenter', 'Das Diagnosecenter erkennt fehlende PHP-Erweiterungen, ungeeignete Grenzwerte und Dateisystemprobleme.'),
                $help->excerpt('RC_5_0_CHECKLISTE.md', 'Verbindliche Abnahmepunkte', 'RC-Bereitschaft', 'Die Releaseprüfung bewertet zusätzlich Dateien, Routen und Dokumentationspflichten.'),
            ],
        ]);
    }
}
