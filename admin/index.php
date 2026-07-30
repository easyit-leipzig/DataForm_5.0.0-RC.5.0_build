<?php
declare(strict_types=1);

/*
 * Fallback für Apache-Installationen, in denen mod_rewrite oder AllowOverride
 * nicht aktiv ist. Die eigentliche Adminseite bleibt MVC-basiert.
 */
require dirname(__DIR__) . '/autoload.php';

use EasyDidak\Core\Config;
use EasyDidak\Core\Session;
use EasyDidak\Controllers\AdminController;

Config::load(dirname(__DIR__));
Session::start();

$baseUrl = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php'))), '/');
if (!defined('BASE_URL')) {
    define('BASE_URL', $baseUrl);
}

(new AdminController())->index();
