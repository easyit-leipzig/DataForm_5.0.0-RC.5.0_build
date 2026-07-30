<?php
declare(strict_types=1);
namespace EasyDidak\Controllers;
use EasyDidak\Core\{AuditLog,Auth,Database,Session,Totp,TrustedDevice,View};
use PDO;
final class TwoFactorController
{
    public function challengeForm(): void { if(!Session::get('auth_2fa_pending')){$this->go('/login');} $pending=Session::get('auth_2fa_pending');$days=is_array($pending)?TrustedDevice::allowedDays((int)$pending['id']):0; View::render('auth/two-factor',['title'=>'Zwei-Faktor-Anmeldung','error'=>Session::get('auth_error',''),'csrf'=>Session::csrfToken(),'trustedDeviceDays'=>$days]);Session::remove('auth_error'); }
    public function challenge(): void {
        if(!Session::verifyCsrf($_POST['_csrf']??null)){$this->forbidden();return;}
        $pending=Session::get('auth_2fa_pending');if(!is_array($pending)){$this->go('/login');}
        $stmt=Database::connection()->prepare('SELECT id,username,role,totp_secret,security_level FROM users WHERE id=:id AND active=1');$stmt->execute(['id'=>(int)$pending['id']]);$u=$stmt->fetch(PDO::FETCH_ASSOC);$code=trim((string)($_POST['code']??''));
        $ok=is_array($u)&&((!empty($u['totp_secret'])&&Totp::verify((string)$u['totp_secret'],$code))||$this->consumeBackup((int)$u['id'],$code));
        if(!$ok){AuditLog::write('login_2fa','/login/2fa','POST','failed',['username'=>$pending['username']??'']);Session::set('auth_error','Der Sicherheitscode ist ungültig.');$this->go('/login/2fa');}
        Auth::completeLogin(['id'=>(int)$u['id'],'username'=>(string)$u['username'],'role'=>(string)$u['role'],'security_level'=>(string)($u['security_level']??'standard')]);Session::remove('auth_2fa_pending');
        $trusted=false;if(isset($_POST['trust_device'])) $trusted=TrustedDevice::issue((int)$u['id']);
        AuditLog::write('login_2fa','/login/2fa','POST','success',['trusted_device'=>$trusted]);$this->go('/admin');
    }
    public function setupForm(): void {
        $u=Auth::user();if(!$u)$this->go('/login');$pdo=Database::connection();
        $stmt=$pdo->prepare('SELECT totp_enabled,totp_secret FROM users WHERE id=:id');$stmt->execute(['id'=>$u['id']]);$row=$stmt->fetch(PDO::FETCH_ASSOC)?:[];
        $secret=Session::get('totp_setup_secret');if(!$secret&&!((int)($row['totp_enabled']??0)===1)){$secret=Totp::secret();Session::set('totp_setup_secret',$secret);}
        $devices=[];if((int)($row['totp_enabled']??0)===1){$d=$pdo->prepare('SELECT id,device_label,ip_address,user_agent,created_at,last_used_at,expires_at FROM user_trusted_devices WHERE user_id=:id AND revoked_at IS NULL AND expires_at>NOW() ORDER BY last_used_at DESC');$d->execute(['id'=>$u['id']]);$devices=$d->fetchAll(PDO::FETCH_ASSOC);}
        View::render('auth/two-factor-setup',['title'=>'Zwei-Faktor-Authentifizierung','enabled'=>(int)($row['totp_enabled']??0)===1,'secret'=>$secret,'uri'=>$secret?Totp::uri($secret,(string)$u['username']):'','codes'=>Session::get('new_backup_codes',[]),'devices'=>$devices,'csrf'=>Session::csrfToken(),'error'=>Session::get('auth_error',''),'success'=>Session::get('flash_success','')]);
        Session::remove('auth_error');Session::remove('new_backup_codes');Session::remove('flash_success');
    }
    public function enable(): void { if(!Session::verifyCsrf($_POST['_csrf']??null)){$this->forbidden();return;}$u=Auth::user();$secret=(string)Session::get('totp_setup_secret','');if(!$u||$secret===''||!Totp::verify($secret,(string)($_POST['code']??''))){Session::set('auth_error','Einrichtungscode ungültig.');$this->go('/account/2fa');}
        $codes=$this->generateCodes();$pdo=Database::connection();$pdo->beginTransaction();$pdo->prepare('UPDATE users SET totp_enabled=1,totp_secret=:s WHERE id=:id')->execute(['s'=>$secret,'id'=>$u['id']]);$this->storeCodes((int)$u['id'],$codes);$pdo->commit();Session::remove('totp_setup_secret');Session::set('new_backup_codes',$codes);AuditLog::write('2fa_enable','/account/2fa','POST','success');$this->go('/account/2fa'); }
    public function regenerateCodes(): void { if(!Session::verifyCsrf($_POST['_csrf']??null)){$this->forbidden();return;}$u=Auth::user();if(!$u)$this->go('/login');$codes=$this->generateCodes();$this->storeCodes((int)$u['id'],$codes);Session::set('new_backup_codes',$codes);AuditLog::write('2fa_backup_regenerate','/account/2fa','POST','success');$this->go('/account/2fa'); }
    public function revokeDevice(): void { if(!Session::verifyCsrf($_POST['_csrf']??null)){$this->forbidden();return;}$u=Auth::user();if(!$u)$this->go('/login');TrustedDevice::revoke((int)$u['id'],(int)($_POST['device_id']??0));Session::set('flash_success','Das vertrauenswürdige Gerät wurde widerrufen.');AuditLog::write('2fa_device_revoke','/account/2fa','POST','success');$this->go('/account/2fa'); }
    public function revokeAllDevices(): void { if(!Session::verifyCsrf($_POST['_csrf']??null)){$this->forbidden();return;}$u=Auth::user();if(!$u)$this->go('/login');TrustedDevice::revokeAll((int)$u['id']);Session::set('flash_success','Alle vertrauenswürdigen Geräte wurden widerrufen.');AuditLog::write('2fa_devices_revoke_all','/account/2fa','POST','success');$this->go('/account/2fa'); }
    public function disable(): void { if(!Session::verifyCsrf($_POST['_csrf']??null)){$this->forbidden();return;}$u=Auth::user();if(!$u)$this->go('/login');if(Auth::requiresTwoFactorSetup()){Session::set('auth_error','Die Zwei-Faktor-Authentifizierung ist für dieses Konto verpflichtend und kann nicht deaktiviert werden.');$this->go('/account/2fa');}$pdo=Database::connection();$pdo->beginTransaction();$pdo->prepare('UPDATE users SET totp_enabled=0,totp_secret=NULL WHERE id=:id')->execute(['id'=>$u['id']]);$pdo->prepare('DELETE FROM user_backup_codes WHERE user_id=:id')->execute(['id'=>$u['id']]);$pdo->prepare('UPDATE user_trusted_devices SET revoked_at=NOW() WHERE user_id=:id AND revoked_at IS NULL')->execute(['id'=>$u['id']]);$pdo->commit();TrustedDevice::forgetCurrent();AuditLog::write('2fa_disable','/account/2fa','POST','success');$this->go('/account/2fa'); }
    private function generateCodes(): array {$codes=[];for($i=0;$i<8;$i++)$codes[]=strtoupper(bin2hex(random_bytes(4)));return $codes;}
    private function storeCodes(int $uid,array $codes):void{$pdo=Database::connection();$pdo->prepare('DELETE FROM user_backup_codes WHERE user_id=:id')->execute(['id'=>$uid]);$ins=$pdo->prepare('INSERT INTO user_backup_codes(user_id,code_hash) VALUES(:id,:h)');foreach($codes as $c)$ins->execute(['id'=>$uid,'h'=>password_hash($c,PASSWORD_DEFAULT)]);}
    private function consumeBackup(int $uid,string $code): bool {$s=Database::connection()->prepare('SELECT id,code_hash FROM user_backup_codes WHERE user_id=:id AND used_at IS NULL');$s->execute(['id'=>$uid]);foreach($s->fetchAll(PDO::FETCH_ASSOC) as $r){if(password_verify(strtoupper($code),(string)$r['code_hash'])){Database::connection()->prepare('UPDATE user_backup_codes SET used_at=NOW() WHERE id=:id')->execute(['id'=>$r['id']]);return true;}}return false;}
    private function go(string $p): never {header('Location: '.(defined('BASE_URL')?BASE_URL:'').$p);exit;} private function forbidden():void{http_response_code(403);View::render('errors/403',['title'=>'Zugriff verweigert','message'=>'Ungültiges Sicherheitstoken.']);}
}
