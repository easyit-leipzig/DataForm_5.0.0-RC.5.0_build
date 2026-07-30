<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\Auth;
use EasyDidak\Core\Config;
use EasyDidak\Core\Database;
use EasyDidak\Core\View;
use PDO;

final class SecurityController
{
    public function index(): void
    {
        if (Auth::role() !== 'admin') {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Zugriff verweigert', 'message' => 'Nur Administratoren dürfen die Sicherheitsübersicht öffnen.']);
            return;
        }

        $pdo = Database::connection();
        $status = trim((string)($_GET['status'] ?? ''));
        $username = trim((string)($_GET['username'] ?? ''));
        $days = max(1, min(90, (int)($_GET['days'] ?? 14)));

        $where = ["action = 'login'", 'created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)'];
        $params = ['days' => $days];
        if (in_array($status, ['success', 'failed'], true)) {
            $where[] = 'status = :status';
            $params['status'] = $status;
        }
        if ($username !== '') {
            $where[] = "(username LIKE :username1 OR JSON_UNQUOTE(JSON_EXTRACT(details_json, '$.username')) LIKE :username2)";
            $params['username1'] = '%' . $username . '%';
            $params['username2'] = '%' . $username . '%';
        }

        $sql = 'SELECT id,user_id,username,role,status,ip_address,user_agent,details_json,created_at FROM audit_logs WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT 500';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($events as &$event) {
            $details = json_decode((string)($event['details_json'] ?? ''), true);
            $event['display_username'] = (string)($event['username'] ?: ($details['username'] ?? 'unbekannt'));
        }
        unset($event);

        $summary = $pdo->query("SELECT
            SUM(action='login' AND status='success' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) AS success_24h,
            SUM(action='login' AND status='failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) AS failed_24h,
            COUNT(DISTINCT CASE WHEN action='login' AND status='failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN ip_address END) AS failed_ips_24h
            FROM audit_logs")->fetch(PDO::FETCH_ASSOC) ?: [];

        $locked = $pdo->query("SELECT id,username,role,active,failed_login_attempts,locked_until,last_failed_login_at,last_login_at FROM users WHERE locked_until > NOW() OR failed_login_attempts > 0 OR active = 0 ORDER BY locked_until DESC, username")->fetchAll(PDO::FETCH_ASSOC);

        View::render('admin/security/index', [
            'title' => 'Sicherheitsübersicht',
            'events' => $events,
            'summary' => $summary,
            'lockedUsers' => $locked,
            'filters' => ['status'=>$status,'username'=>$username,'days'=>$days],
            'maxAttempts' => (int)Config::get('security.max_login_attempts', 5),
            'lockoutMinutes' => (int)ceil((int)Config::get('security.login_lockout_seconds', 900) / 60),
        ]);
    }
}
