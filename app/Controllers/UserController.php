<?php
declare(strict_types=1);
namespace EasyDidak\Controllers;

use EasyDidak\Core\Auth;
use EasyDidak\Core\Database;
use EasyDidak\Core\Config;
use EasyDidak\Core\Session;
use EasyDidak\Core\View;
use EasyDidak\Core\AuditLog;
use PDO;
use RuntimeException;
use Throwable;

final class UserController
{
    private const ROLES = ['admin','editor','viewer'];

    public function index(): void
    {
        $stmt=Database::connection()->query('SELECT id,username,role,active,failed_login_attempts,locked_until,last_failed_login_at,last_login_at,created_at,updated_at FROM users ORDER BY username');
        View::render('admin/users/index',['title'=>'Benutzerverwaltung','users'=>$stmt->fetchAll(PDO::FETCH_ASSOC),'csrf'=>Session::csrfToken()]);
    }

    public function create(): void
    {
        View::render('admin/users/form',['title'=>'Benutzer anlegen','user'=>['id'=>0,'username'=>'','role'=>'viewer','active'=>1],'error'=>'','csrf'=>Session::csrfToken(),'mode'=>'create']);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        try {
            [$username,$role,$active]=$this->validatedInput();
            $password=(string)($_POST['password']??'');
            $this->validatePassword($password);
            $stmt=Database::connection()->prepare('INSERT INTO users(username,password_hash,role,active) VALUES(:username,:password_hash,:role,:active)');
            $stmt->execute(['username'=>$username,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'role'=>$role,'active'=>$active]);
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
            [$username,$role,$active]=$this->validatedInput();
            if ($id===Auth::id() && $active===0) throw new RuntimeException('Das aktuell angemeldete Administratorkonto kann nicht deaktiviert werden.');
            if ($id===Auth::id() && $role!=='admin') throw new RuntimeException('Dem aktuell angemeldeten Administratorkonto kann die Administratorrolle nicht entzogen werden.');
            $password=(string)($_POST['password']??'');
            $unlock=isset($_POST['unlock_account']);
            if ($password!=='') {
                $this->validatePassword($password);
                $sql='UPDATE users SET username=:username,role=:role,active=:active,password_hash=:password_hash,password_changed_at=NOW()'.($unlock?',failed_login_attempts=0,locked_until=NULL,last_failed_login_at=NULL':'').' WHERE id=:id';
                $params=['username'=>$username,'role'=>$role,'active'=>$active,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'id'=>$id];
            } else {
                $sql='UPDATE users SET username=:username,role=:role,active=:active'.($unlock?',failed_login_attempts=0,locked_until=NULL,last_failed_login_at=NULL':'').' WHERE id=:id';
                $params=['username'=>$username,'role'=>$role,'active'=>$active,'id'=>$id];
            }
            $stmt=Database::connection()->prepare($sql); $stmt->execute($params);
            Session::set('flash_success','Der Benutzer wurde aktualisiert.');
            $this->redirect();
        } catch (Throwable $e) {
            View::render('admin/users/form',['title'=>'Benutzer bearbeiten','user'=>$_POST+['id'=>$id],'error'=>$this->friendlyError($e),'csrf'=>Session::csrfToken(),'mode'=>'edit']);
        }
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
        if (!preg_match('/^[A-Za-z0-9._-]{3,100}$/',$username)) throw new RuntimeException('Der Anmeldename muss 3 bis 100 Zeichen lang sein und darf Buchstaben, Zahlen, Punkt, Unterstrich und Bindestrich enthalten.');
        if (!in_array($role,self::ROLES,true)) throw new RuntimeException('Die ausgewählte Rolle ist ungültig.');
        return [$username,$role,$active];
    }
    private function validatePassword(string $password): void
    {
        $minimum=max(12,(int)Config::get('security.password_min_length',12));
        if (strlen($password)<$minimum || !preg_match('/[A-Z]/',$password) || !preg_match('/[a-z]/',$password) || !preg_match('/\d/',$password) || !preg_match('/[^A-Za-z0-9]/',$password)) {
            throw new RuntimeException('Das Passwort muss mindestens '.$minimum.' Zeichen sowie Großbuchstaben, Kleinbuchstaben, Ziffern und Sonderzeichen enthalten.');
        }
        $username=trim((string)($_POST['username']??''));
        if ($username!=='' && stripos($password,$username)!==false) throw new RuntimeException('Das Passwort darf den Anmeldenamen nicht enthalten.');
    }
    private function find(int $id): array
    {
        $stmt=Database::connection()->prepare('SELECT id,username,role,active,failed_login_attempts,locked_until,last_failed_login_at,last_login_at,created_at,updated_at,totp_enabled FROM users WHERE id=:id'); $stmt->execute(['id'=>$id]);
        $user=$stmt->fetch(PDO::FETCH_ASSOC); if(!is_array($user)) throw new RuntimeException('Benutzer nicht gefunden.'); return $user;
    }
    private function verifyCsrf(): void { if(!Session::verifyCsrf($_POST['_csrf']??null)) throw new RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.'); }
    private function redirect(): never { header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/users'); exit; }
    private function friendlyError(Throwable $e): string { return str_contains($e->getMessage(),'Duplicate')?'Der Anmeldename ist bereits vergeben.':$e->getMessage(); }
}
