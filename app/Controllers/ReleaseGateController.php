<?php
declare(strict_types=1);
namespace EasyDidak\Controllers;
use EasyDidak\Core\Config;
use EasyDidak\Core\View;
use EasyDidak\Services\ReleaseGate;
use EasyDidak\Services\DocumentationHelp;
final class ReleaseGateController
{
    public function index(): void
    {
        $root=dirname(__DIR__,2);
        $help=new DocumentationHelp($root);
        View::render('admin/release-gate/index',['title'=>'Release-Gate','report'=>(new ReleaseGate($root))->evaluate(),'version'=>(string)Config::get('app.version','unbekannt'),'helpItems'=>[$help->excerpt('PHASE_25_RELEASE_GATE.md','Ziel','Release-Gate','Das Release-Gate bündelt automatische Prüfungen und manuelle Zielumgebungsabnahmen.')]]);
    }
}
