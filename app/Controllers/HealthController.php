<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\Config;
use EasyDidak\Services\SystemRequirements;
use Throwable;

final class HealthController
{
    public function index(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');
        try {
            $root = dirname(__DIR__, 2);
            $report = (new SystemRequirements($root))->run();
            $healthy = (int)$report['summary']['fehler'] === 0;
            http_response_code($healthy ? 200 : 503);
            echo json_encode([
                'status' => $healthy ? 'ok' : 'degraded',
                'product' => (string)Config::get('app.name', 'DataForm'),
                'version' => (string)Config::get('app.version', 'unbekannt'),
                'phase' => (int)Config::get('app.phase', 0),
                'required_errors' => (int)$report['summary']['fehler'],
                'warnings' => (int)$report['summary']['warnungen'],
                'time' => date(DATE_ATOM),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (Throwable) {
            http_response_code(503);
            echo json_encode(['status' => 'unavailable'], JSON_UNESCAPED_SLASHES);
        }
    }
}
