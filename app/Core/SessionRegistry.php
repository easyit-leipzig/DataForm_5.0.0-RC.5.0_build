<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use PDO;

final class SessionRegistry
{
    private const KEY = 'auth_session_token';

    public static function open(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        Session::set(self::KEY, $token);
        $stmt = Database::connection()->prepare(
            'INSERT INTO user_sessions (user_id, token_hash, ip_address, user_agent, created_at, last_activity_at, expires_at)
             VALUES (:user_id, :token_hash, :ip, :agent, NOW(), NOW(), :expires_at)'
        );
        $level = self::userSecurityLevel($userId);
        $profile = SecurityProfile::effective($level);
        $timeout = max(300, (int)$profile['session_idle_timeout']);
        $stmt->execute([
            'user_id' => $userId,
            'token_hash' => hash('sha256', $token),
            'ip' => substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            'agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
            'expires_at' => date('Y-m-d H:i:s', time() + min($timeout, (int)$profile['session_absolute_timeout'])),
        ]);
    }

    public static function validAndTouch(int $userId): bool
    {
        $token = (string)Session::get(self::KEY, '');
        if ($token === '') return false;
        $stmt = Database::connection()->prepare(
            'SELECT id FROM user_sessions WHERE user_id=:user_id AND token_hash=:token_hash AND revoked_at IS NULL AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute(['user_id'=>$userId,'token_hash'=>hash('sha256',$token)]);
        $id = $stmt->fetchColumn();
        if (!$id) return false;
        $profile = SecurityProfile::effective(self::userSecurityLevel($userId));
        $idle = max(300, (int)$profile['session_idle_timeout']);
        $absolute = max(900, (int)$profile['session_absolute_timeout']);
        $createdStmt = Database::connection()->prepare('SELECT created_at FROM user_sessions WHERE id=:id');
        $createdStmt->execute(['id'=>(int)$id]);
        $created = strtotime((string)$createdStmt->fetchColumn()) ?: time();
        $expires = min(time()+$idle, $created+$absolute);
        if ($expires <= time()) return false;
        $update = Database::connection()->prepare('UPDATE user_sessions SET last_activity_at=NOW(), expires_at=:expires_at WHERE id=:id');
        $update->execute(['expires_at'=>date('Y-m-d H:i:s', $expires),'id'=>(int)$id]);
        self::cleanup(false);
        return true;
    }

    public static function closeCurrent(): void
    {
        $token=(string)Session::get(self::KEY,'');
        if($token!==''){
            $stmt=Database::connection()->prepare('UPDATE user_sessions SET revoked_at=NOW() WHERE token_hash=:token_hash AND revoked_at IS NULL');
            $stmt->execute(['token_hash'=>hash('sha256',$token)]);
        }
        Session::remove(self::KEY);
    }

    public static function currentHash(): string
    {
        $token=(string)Session::get(self::KEY,'');
        return $token===''?'':hash('sha256',$token);
    }

    public static function activeForUser(int $userId): array
    {
        $stmt=Database::connection()->prepare('SELECT id,ip_address,user_agent,created_at,last_activity_at,expires_at,token_hash FROM user_sessions WHERE user_id=:id AND revoked_at IS NULL AND expires_at>NOW() ORDER BY last_activity_at DESC');
        $stmt->execute(['id'=>$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function activeAll(): array
    {
        return Database::connection()->query('SELECT s.id,s.user_id,u.username,u.role,s.ip_address,s.user_agent,s.created_at,s.last_activity_at,s.expires_at FROM user_sessions s JOIN users u ON u.id=s.user_id WHERE s.revoked_at IS NULL AND s.expires_at>NOW() ORDER BY s.last_activity_at DESC LIMIT 1000')->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function cleanup(bool $force=false): array
    {
        $probability=max(0,min(100,SecurityPolicy::get('session_cleanup_probability')));
        if(!$force && ($probability===0 || random_int(1,100)>$probability)) return ['deleted'=>0,'executed'=>false];
        $days=max(1,SecurityPolicy::get('session_retention_days'));
        $stmt=Database::connection()->prepare('DELETE FROM user_sessions WHERE (expires_at < NOW() OR revoked_at IS NOT NULL) AND COALESCE(revoked_at,expires_at) < DATE_SUB(NOW(), INTERVAL :days DAY)');
        $stmt->bindValue('days',$days,PDO::PARAM_INT);
        $stmt->execute();
        return ['deleted'=>$stmt->rowCount(),'executed'=>true];
    }

    public static function statistics(): array
    {
        $row=Database::connection()->query("SELECT COUNT(*) total, SUM(CASE WHEN revoked_at IS NULL AND expires_at>NOW() THEN 1 ELSE 0 END) active, SUM(CASE WHEN revoked_at IS NOT NULL OR expires_at<=NOW() THEN 1 ELSE 0 END) inactive FROM user_sessions")->fetch(PDO::FETCH_ASSOC);
        return ['total'=>(int)($row['total']??0),'active'=>(int)($row['active']??0),'inactive'=>(int)($row['inactive']??0)];
    }

    private static function userSecurityLevel(int $userId): string
    {
        $stmt = Database::connection()->prepare('SELECT security_level FROM users WHERE id=:id LIMIT 1');
        $stmt->execute(['id'=>$userId]);
        return SecurityProfile::normalize((string)($stmt->fetchColumn() ?: 'standard'));
    }

    public static function revoke(int $sessionId, ?int $userId=null): void
    {
        $sql='UPDATE user_sessions SET revoked_at=NOW() WHERE id=:id AND revoked_at IS NULL';
        $params=['id'=>$sessionId];
        if($userId!==null){$sql.=' AND user_id=:user_id';$params['user_id']=$userId;}
        $stmt=Database::connection()->prepare($sql);$stmt->execute($params);
    }

    public static function revokeUser(int $userId, string $exceptHash=''): void
    {
        $sql='UPDATE user_sessions SET revoked_at=NOW() WHERE user_id=:user_id AND revoked_at IS NULL';
        $params=['user_id'=>$userId];
        if($exceptHash!==''){$sql.=' AND token_hash<>:hash';$params['hash']=$exceptHash;}
        $stmt=Database::connection()->prepare($sql);$stmt->execute($params);
    }
}
