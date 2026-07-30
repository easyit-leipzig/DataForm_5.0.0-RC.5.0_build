<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\AuditLog;
use EasyDidak\Core\Auth;
use EasyDidak\Core\Session;
use EasyDidak\Core\View;

final class AuthController
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin');
            exit;
        }
        $error = Session::get('auth_error');
        Session::remove('auth_error');
        View::render('auth/login', ['title' => 'Anmeldung', 'error' => $error]);
    }

    public function login(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Zugriff verweigert', 'message' => 'Ungültiges Sicherheitstoken.']);
            return;
        }
        $username = trim((string)($_POST['username'] ?? ''));
        if (Auth::attempt($username, (string)($_POST['password'] ?? ''))) {
            AuditLog::write('login', '/login', 'POST', 'success');
            if (Auth::failureReason() === 'two_factor') { header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login/2fa'); exit; }
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin');
            exit;
        }
        AuditLog::write('login', '/login', 'POST', 'failed', ['username' => $username]);
        $message = Auth::failureReason() === 'locked'
            ? 'Das Konto ist vorübergehend gesperrt. Versuchen Sie es später erneut oder wenden Sie sich an einen Administrator.'
            : 'Anmeldung fehlgeschlagen. Prüfen Sie Benutzername, Passwort und Benutzerstatus.';
        Session::set('auth_error', $message);
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
        exit;
    }

    public function logout(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Zugriff verweigert', 'message' => 'Ungültiges Sicherheitstoken.']);
            return;
        }
        AuditLog::write('logout', '/logout', 'POST', 'success');
        Auth::logout();
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login');
        exit;
    }
}
