<?php
declare(strict_types=1);
namespace EasyDidak\Controllers;
use EasyDidak\Core\AuditLog;
use EasyDidak\Core\Auth;
use EasyDidak\Core\Config;
use EasyDidak\Core\Session;
use EasyDidak\Core\View;
use EasyDidak\Services\DocumentationHelp;
use EasyDidak\Services\ReleaseApproval;
use EasyDidak\Services\ReleaseGate;
use RuntimeException;
final class AcceptanceWizardController
{
    public function index():void{
        $root=dirname(__DIR__,2);$help=new DocumentationHelp($root);
        View::render('admin/acceptance-wizard/index',['title'=>'Zielumgebungsabnahme','version'=>(string)Config::get('app.version','unbekannt'),'report'=>(new ReleaseGate($root))->evaluate(),'csrf'=>Session::csrfToken(),'helpItems'=>[$help->excerpt('PHASE_26_ZIELUMGEBUNGSABNAHME.md','Ziel','Zielumgebungsabnahme','Der Assistent führt durch die sechs noch offenen realen Freigabeprüfungen.')]]);
    }
    public function update():void{
        $base=defined('BASE_URL')?BASE_URL:'';
        if(!Session::verifyCsrf($_POST['_csrf']??null)){http_response_code(403);Session::set('flash_error','Ungültiges Sicherheitstoken.');header('Location: '.$base.'/admin/acceptance-wizard');return;}
        $key=(string)($_POST['key']??'');$action=(string)($_POST['action']??'');$note=(string)($_POST['note']??'');$user=(string)(Auth::user()['username']??'admin');
        try{$store=new ReleaseApproval(dirname(__DIR__,2));if($action==='approve')$store->approve($key,$note,$user);elseif($action==='revoke')$store->revoke($key,$note,$user);else throw new RuntimeException('Unbekannte Aktion.');AuditLog::write('release_approval',$key,'POST',$action,['note'=>$note]);Session::set('flash_success',$action==='approve'?'Prüfung bestätigt.':'Bestätigung zurückgenommen.');}
        catch(RuntimeException $e){Session::set('flash_error',$e->getMessage());}
        header('Location: '.$base.'/admin/acceptance-wizard');
    }
}
