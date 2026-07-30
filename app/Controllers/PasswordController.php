<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\AuditLog;
use EasyDidak\Core\Auth;
use EasyDidak\Core\Database;
use EasyDidak\Core\PasswordPolicy;
use EasyDidak\Core\Session;
use EasyDidak\Core\View;
use PDO;
use RuntimeException;

final class PasswordController
{
    public function form(): void
    {
        if (!Auth::check()) { header('Location: '.BASE_URL.'/login'); exit; }
        $user=$this->current();
        View::render('account/password',['title'=>'Passwort ändern','user'=>$user,'error'=>'','csrf'=>Session::csrfToken()]);
    }

    public function update(): void
    {
        if (!Auth::check()) { header('Location: '.BASE_URL.'/login'); exit; }
        if (!Session::verifyCsrf($_POST['_csrf']??null)) throw new RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.');
        $user=$this->current();
        $current=(string)($_POST['current_password']??'');
        $new=(string)($_POST['new_password']??'');
        $confirm=(string)($_POST['confirm_password']??'');
        try {
            if (!password_verify($current,(string)$user['password_hash'])) throw new RuntimeException('Das bisherige Passwort ist nicht korrekt.');
            if ($new!==$confirm) throw new RuntimeException('Die beiden neuen Passwörter stimmen nicht überein.');
            PasswordPolicy::change((int)$user['id'],(string)$user['username'],(string)$user['security_level'],$new,false);
            Session::remove('password_change_required');
            AuditLog::write('password_changed','/account/password','POST','success');
            Session::set('flash_success','Das Passwort wurde geändert.');
            header('Location: '.BASE_URL.'/admin'); exit;
        } catch (\Throwable $e) {
            View::render('account/password',['title'=>'Passwort ändern','user'=>$user,'error'=>$e->getMessage(),'csrf'=>Session::csrfToken()]);
        }
    }

    private function current(): array
    {
        $stmt=Database::connection()->prepare('SELECT id,username,password_hash,security_level,password_expires_at,force_password_change FROM users WHERE id=:id');
        $stmt->execute(['id'=>Auth::id()]);
        $row=$stmt->fetch(PDO::FETCH_ASSOC);
        if(!is_array($row)) throw new RuntimeException('Benutzer nicht gefunden.');
        return $row;
    }
}
