<?php
declare(strict_types=1);
namespace EasyDidak\Controllers;
use EasyDidak\Core\{AuditLog,Auth,SecurityPolicy,Session,SessionRegistry,View};
final class SecuritySettingsController
{
    public function index(): void
    {
        if(Auth::role()!=='admin'){$this->forbidden();return;}
        View::render('admin/security-settings/index',['title'=>'Sicherheitsrichtlinien','settings'=>SecurityPolicy::all(),'stats'=>SessionRegistry::statistics(),'csrf'=>Session::csrfToken(),'saved'=>(string)($_GET['saved']??'')==='1']);
    }
    public function update(): void
    {
        if(Auth::role()!=='admin'||!Session::verifyCsrf($_POST['_csrf']??null)){$this->forbidden();return;}
        SecurityPolicy::update($_POST);
        AuditLog::write('security_policy_update','/admin/security-settings','POST','success');
        $this->go('/admin/security-settings?saved=1');
    }
    public function cleanup(): void
    {
        if(Auth::role()!=='admin'||!Session::verifyCsrf($_POST['_csrf']??null)){$this->forbidden();return;}
        $result=SessionRegistry::cleanup(true);
        AuditLog::write('session_cleanup','/admin/security-settings/cleanup','POST','success',$result);
        $this->go('/admin/security-settings');
    }
    private function forbidden(): void{http_response_code(403);View::render('errors/403',['title'=>'Zugriff verweigert','message'=>'Die Aktion ist nicht erlaubt.']);}
    private function go(string $p): void{header('Location: '.(defined('BASE_URL')?BASE_URL:'').$p);exit;}
}
