<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\Config;
use EasyDidak\Core\View;

final class HomeController
{
    public function index(): void
    {
        View::render('home', [
            'title' => 'easyDidak',
            'version' => (string)Config::get('app.version', 'unbekannt'),
            'revision' => (string)Config::get('app.revision', ''),
            'buildDate' => (string)Config::get('app.build_date', ''),
            'basePath' => defined('BASE_URL') && BASE_URL !== '' ? BASE_URL : '/',
        ]);
    }
}
