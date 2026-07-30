<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use Throwable;

final class AuditLog
{
    public static function write(string $action, string $route, string $method, string $status, array $details = []): void
    {
        try {
            $stmt = Database::connection()->prepare(
                'INSERT INTO audit_logs (user_id, username, role, action, route, http_method, status, ip_address, user_agent, details_json, created_at)
                 VALUES (:user_id, :username, :role, :action, :route, :http_method, :status, :ip_address, :user_agent, :details_json, NOW())'
            );
            $user = Session::get('auth_user');
            $stmt->execute([
                'user_id' => is_array($user) ? ($user['id'] ?? null) : null,
                'username' => is_array($user) ? ($user['username'] ?? null) : null,
                'role' => is_array($user) ? ($user['role'] ?? null) : null,
                'action' => $action,
                'route' => $route,
                'http_method' => strtoupper($method),
                'status' => $status,
                'ip_address' => substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                'user_agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
                'details_json' => $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        } catch (Throwable $e) {
            Logger::error('Audit-Log konnte nicht geschrieben werden.', ['exception' => $e->getMessage(), 'route' => $route]);
        }
    }
}
