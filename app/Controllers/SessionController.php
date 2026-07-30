<?php
declare(strict_types=1);
namespace EasyDidak\Controllers;
use EasyDidak\Core\{AuditLog,Auth,Session,SessionRegistry,View};
final class SessionController
{
    public function account(): void { $u=Auth::user(); if(!$u){$this->go('/login');return;} View::render('auth/sessions',['title'=>'Aktive Sitzungen','sessions'=>SessionRegistry::activeForUser((int)$u['id']),'currentHash'=>SessionRegistry::currentHash(),'csrf'=>Session::csrfToken()]); }
    public function revokeOwn(): void { if(!$this->csrf())return; $u=Auth::user(); if(!$u){$this->go('/login');return;} $id=(int)($_POST['session_id']??0); SessionRegistry::revoke($id,(int)$u['id']); AuditLog::write('session_revoke','/account/sessions/revoke','POST','success',['session_id'=>$id]); if((string)($_POST['current']??'')==='1'){Auth::logout();$this->go('/login');return;} $this->go('/account/sessions'); }
    public function revokeOtherOwn(): void { if(!$this->csrf())return; $u=Auth::user(); if(!$u){$this->go('/login');return;} SessionRegistry::revokeUser((int)$u['id'],SessionRegistry::currentHash()); AuditLog::write('sessions_revoke_others','/account/sessions/revoke-others','POST','success'); $this->go('/account/sessions'); }
    public function admin(): void { if(Auth::role()!=='admin'){$this->forbidden();return;} View::render('admin/sessions/index',['title'=>'Aktive Sitzungen','sessions'=>SessionRegistry::activeAll(),'csrf'=>Session::csrfToken()]); }
    public function adminRevoke(): void { if(!$this->csrf()||Auth::role()!=='admin')return; $id=(int)($_POST['session_id']??0); SessionRegistry::revoke($id); AuditLog::write('admin_session_revoke','/admin/sessions/revoke','POST','success',['session_id'=>$id]); $this->go('/admin/sessions'); }
    public function adminRevokeUser(): void { if(!$this->csrf()||Auth::role()!=='admin')return; $uid=(int)($_POST['user_id']??0); $except=$uid===Auth::id()?SessionRegistry::currentHash():''; SessionRegistry::revokeUser($uid,$except); AuditLog::write('admin_user_sessions_revoke','/admin/sessions/revoke-user','POST','success',['user_id'=>$uid]); $this->go('/admin/sessions'); }
    private function csrf(): bool { if(Session::verifyCsrf($_POST['_csrf']??null))return true; $this->forbidden();return false; }
    private function forbidden(): void { http_response_code(403);View::render('errors/403',['title'=>'Zugriff verweigert','message'=>'Die Aktion ist nicht erlaubt.']); }
    private function go(string $p): void { header('Location: '.(defined('BASE_URL')?BASE_URL:'').$p);exit; }
}
