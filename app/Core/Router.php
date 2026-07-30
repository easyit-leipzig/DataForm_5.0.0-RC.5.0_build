<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use Throwable;

final class Router
{
    private array $routes = [];
    private string $baseUrl = '';

    public function get(string $path, callable|array $handler): void
    {
        $this->routes['GET'][$this->normalizeRoute($path)] = $handler;
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->routes['POST'][$this->normalizeRoute($path)] = $handler;
    }

    public function dispatch(string $method, string $uri, string $baseUrl = ''): void
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        if (!defined('BASE_URL')) {
            define('BASE_URL', $this->baseUrl);
        }

        $path = (string)parse_url($uri, PHP_URL_PATH);
        if ($this->baseUrl !== '' && str_starts_with($path, $this->baseUrl)) {
            $path = substr($path, strlen($this->baseUrl));
        }
        $path = $this->normalizeRoute($path);
        $method = strtoupper($method);
        $handler = $this->routes[$method][$path] ?? null;

        if ($handler === null) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Seite nicht gefunden', 'baseUrl' => $this->baseUrl]);
            return;
        }

        $protected = str_starts_with($path, '/admin');
        if ($protected && !Auth::check()) {
            Session::set('intended_url', $path);
            header('Location: ' . $this->baseUrl . '/login');
            exit;
        }
        if ($protected && Session::get('password_change_required', false)) {
            Session::set('auth_error', 'Das Passwort ist abgelaufen oder muss geändert werden.');
            header('Location: ' . $this->baseUrl . '/account/password');
            exit;
        }
        if ($protected && Auth::requiresTwoFactorSetup()) {
            Session::set('auth_error', 'Für dieses Konto ist die Einrichtung der Zwei-Faktor-Authentifizierung erforderlich.');
            header('Location: ' . $this->baseUrl . '/account/2fa');
            exit;
        }
        if ($protected && !Auth::canAccess($method, $path)) {
            AuditLog::write('authorization', $path, $method, 'denied');
            http_response_code(403);
            View::render('errors/403', ['title' => 'Zugriff verweigert', 'message' => 'Ihre Rolle darf diese Aktion nicht ausführen.']);
            return;
        }

        $audit = $protected && $method !== 'GET' && (bool)Config::get('security.audit_enabled', true);
        if ($audit) {
            AuditLog::write('admin_action', $path, $method, 'started');
        }
        try {
            if (is_array($handler)) {
                [$class, $action] = $handler;
                (new $class())->{$action}();
            } else {
                $handler();
            }
            if ($audit) {
                AuditLog::write('admin_action', $path, $method, 'success');
            }
        } catch (Throwable $e) {
            if ($audit) {
                AuditLog::write('admin_action', $path, $method, 'failed', ['exception' => $e::class]);
            }
            throw $e;
        }
    }

    private function normalizeRoute(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }
}
