<?php
declare(strict_types=1);
namespace EasyDidak\Controllers;

use EasyDidak\Core\Auth;
use EasyDidak\Core\Database;
use EasyDidak\Core\Config;
use EasyDidak\Core\SecurityProfile;
use EasyDidak\Core\PasswordPolicy;
use EasyDidak\Core\Session;
use EasyDidak\Core\View;
use EasyDidak\Core\AuditLog;
use PDO;
use RuntimeException;
use Throwable;

final class UserController
{
    private const ROLES = ['admin','editor','viewer'];
    private const SECURITY_LEVELS = ['basic','standard','enhanced','critical'];

    public function index(): void
    {
        $stmt=Database::connection()->query('SELECT id,username,role,active,security_level,force_2fa,totp_enabled,failed_login_attempts,locked_until,last_failed_login_at,last_login_at,password_changed_at,password_expires_at,force_password_change,created_at,updated_at FROM users ORDER BY username');
        $users=$stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach($users as &$user){
            $user['password_status']=(int)($user['force_password_change']??0)===1 ? 'Wechsel erforderlich' : PasswordPolicy::expiryState($user['password_expires_at']??null,(string)($user['security_level']??'standard'));
            $user['password_warning_days']=(int)SecurityProfile::effective((string)($user['security_level']??'standard'))['password_warning_days'];
        }
        unset($user);
        View::render('admin/users/index',['title'=>'Benutzerverwaltung','users'=>$users,'csrf'=>Session::csrfToken()]);
    }

    public function create(): void
    {
        View::render('admin/users/form',['title'=>'Benutzer anlegen','user'=>['id'=>0,'username'=>'','role'=>'viewer','active'=>1,'security_level'=>'standard','force_2fa'=>0,'totp_enabled'=>0],'error'=>'','csrf'=>Session::csrfToken(),'mode'=>'create']);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        try {
            [$username,$role,$active,$securityLevel,$forceTwoFactor]=$this->validatedInput();
            $password=(string)($_POST['password']??'');
            $this->validatePassword($password, $securityLevel);
            $profile=SecurityProfile::effective($securityLevel);
            $expires=date('Y-m-d H:i:s',time()+((int)$profile['password_max_age_days']*86400));
            $stmt=Database::connection()->prepare('INSERT INTO users(username,password_hash,role,active,security_level,force_2fa,password_changed_at,password_expires_at,force_password_change) VALUES(:username,:password_hash,:role,:active,:security_level,:force_2fa,NOW(),:expires,1)');
            $stmt->execute(['username'=>$username,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'role'=>$role,'active'=>$active,'security_level'=>$securityLevel,'force_2fa'=>$forceTwoFactor,'expires'=>$expires]);
            Session::set('flash_success','Der Benutzer wurde angelegt.');
            $this->redirect();
        } catch (Throwable $e) {
            View::render('admin/users/form',['title'=>'Benutzer anlegen','user'=>$_POST+['id'=>0],'error'=>$this->friendlyError($e),'csrf'=>Session::csrfToken(),'mode'=>'create']);
        }
    }

    public function edit(): void
    {
        $user=$this->find((int)($_GET['id']??0));
        View::render('admin/users/form',['title'=>'Benutzer bearbeiten','user'=>$user,'error'=>'','csrf'=>Session::csrfToken(),'mode'=>'edit']);
    }

    public function update(): void
    {
        $this->verifyCsrf();
        $id=(int)($_POST['id']??0);
        try {
            $existing=$this->find($id);
            [$username,$role,$active,$securityLevel,$forceTwoFactor]=$this->validatedInput();
            if ($id===Auth::id() && $active===0) throw new RuntimeException('Das aktuell angemeldete Administratorkonto kann nicht deaktiviert werden.');
            if ($id===Auth::id() && $role!=='admin') throw new RuntimeException('Dem aktuell angemeldeten Administratorkonto kann die Administratorrolle nicht entzogen werden.');
            $password=(string)($_POST['password']??'');
            $unlock=isset($_POST['unlock_account']);
            $sql='UPDATE users SET username=:username,role=:role,active=:active,security_level=:security_level,force_2fa=:force_2fa'.($unlock?',failed_login_attempts=0,locked_until=NULL,last_failed_login_at=NULL':'').' WHERE id=:id';
            $params=['username'=>$username,'role'=>$role,'active'=>$active,'security_level'=>$securityLevel,'force_2fa'=>$forceTwoFactor,'id'=>$id];
            $stmt=Database::connection()->prepare($sql); $stmt->execute($params);
            if ($password!=='') {
                PasswordPolicy::change($id,$username,$securityLevel,$password,true);
            }
            AuditLog::write('user_security_policy_updated','/admin/users/update','POST','success',['target_user_id'=>$id,'security_level'=>$securityLevel,'force_2fa'=>$forceTwoFactor]);
            Session::set('flash_success','Der Benutzer wurde aktualisiert.');
            $this->redirect();
        } catch (Throwable $e) {
            View::render('admin/users/form',['title'=>'Benutzer bearbeiten','user'=>$_POST+['id'=>$id],'error'=>$this->friendlyError($e),'csrf'=>Session::csrfToken(),'mode'=>'edit']);
        }
    }



    public function forcePasswordChange(): void
    {
        $this->verifyCsrf();
        $id=(int)($_POST['id']??0);
        $user=$this->find($id);
        $pdo=Database::connection();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE users SET force_password_change=1 WHERE id=:id')->execute(['id'=>$id]);
            PasswordPolicy::reopenPasswordAction(
                $pdo,
                $id,
                'forced',
                'admin_password_change_forced',
                'Durch einen Administrator erneut geöffnet: Passwortwechsel beim nächsten Login erforderlich.',
                Auth::id()
            );
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        AuditLog::write('admin_force_password_change','/admin/users/force-password-change','POST','success',['target_user_id'=>$id,'target_username'=>$user['username']]);
        Session::set('flash_success','Beim nächsten Login muss der Benutzer sein Passwort ändern.');
        $this->redirect();
    }

    public function resetTwoFactor(): void
    {
        $this->verifyCsrf();
        $id=(int)($_POST['id']??0);
        $user=$this->find($id);
        $pdo=Database::connection();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE users SET totp_enabled=0,totp_secret=NULL WHERE id=:id')->execute(['id'=>$id]);
            $pdo->prepare('DELETE FROM user_backup_codes WHERE user_id=:id')->execute(['id'=>$id]);
            $pdo->prepare('UPDATE user_trusted_devices SET revoked_at=NOW() WHERE user_id=:id AND revoked_at IS NULL')->execute(['id'=>$id]);
            $pdo->commit();
            AuditLog::write('admin_2fa_reset','/admin/users/reset-2fa','POST','success',['target_user_id'=>$id,'target_username'=>$user['username']]);
            Session::set('flash_success','Die Zwei-Faktor-Authentifizierung wurde für den Benutzer zurückgesetzt.');
            $this->redirect();
        } catch (Throwable $e) {
            if($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public function destroy(): void
    {
        $this->verifyCsrf();
        $id=(int)($_POST['id']??0);
        if ($id===Auth::id()) throw new RuntimeException('Das aktuell angemeldete Konto kann nicht gelöscht werden.');
        $user=$this->find($id);
        if ((string)$user['role']==='admin' && (int)$user['active']===1) {
            $count=(int)Database::connection()->query("SELECT COUNT(*) FROM users WHERE role='admin' AND active=1")->fetchColumn();
            if ($count<=1) throw new RuntimeException('Der letzte aktive Administrator kann nicht gelöscht werden.');
        }
        $stmt=Database::connection()->prepare('DELETE FROM users WHERE id=:id'); $stmt->execute(['id'=>$id]);
        Session::set('flash_success','Der Benutzer wurde gelöscht.');
        $this->redirect();
    }

    private function validatedInput(): array
    {
        $username=trim((string)($_POST['username']??''));
        $role=(string)($_POST['role']??'viewer');
        $active=isset($_POST['active'])?1:0;
        $securityLevel=(string)($_POST['security_level']??'standard');
        $forceTwoFactor=isset($_POST['force_2fa'])?1:0;
        if (!preg_match('/^[A-Za-z0-9._-]{3,100}$/',$username)) throw new RuntimeException('Der Anmeldename muss 3 bis 100 Zeichen lang sein und darf Buchstaben, Zahlen, Punkt, Unterstrich und Bindestrich enthalten.');
        if (!in_array($role,self::ROLES,true)) throw new RuntimeException('Die ausgewählte Rolle ist ungültig.');
        if (!in_array($securityLevel,self::SECURITY_LEVELS,true)) throw new RuntimeException('Die ausgewählte Sicherheitsstufe ist ungültig.');
        if (in_array($securityLevel,['enhanced','critical'],true)) $forceTwoFactor=1;
        if ($role==='admin' && $securityLevel==='basic') throw new RuntimeException('Administratorkonten dürfen nicht die Sicherheitsstufe Basis verwenden.');
        return [$username,$role,$active,$securityLevel,$forceTwoFactor];
    }
    private function validatePassword(string $password, string $securityLevel): void
    {
        PasswordPolicy::validate($password, trim((string)($_POST['username']??'')), $securityLevel);
    }
    private function find(int $id): array
    {
        $stmt=Database::connection()->prepare('SELECT id,username,role,active,failed_login_attempts,locked_until,last_failed_login_at,last_login_at,created_at,updated_at,totp_enabled,force_2fa,security_level,password_changed_at,password_expires_at,force_password_change FROM users WHERE id=:id'); $stmt->execute(['id'=>$id]);
        $user=$stmt->fetch(PDO::FETCH_ASSOC); if(!is_array($user)) throw new RuntimeException('Benutzer nicht gefunden.'); return $user;
    }
    private function verifyCsrf(): void { if(!Session::verifyCsrf($_POST['_csrf']??null)) throw new RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.'); }
    private function redirect(): never { header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/users'); exit; }
    private function friendlyError(Throwable $e): string { return str_contains($e->getMessage(),'Duplicate')?'Der Anmeldename ist bereits vergeben.':$e->getMessage(); }
}
