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
        $timeout = max(300, (int)Config::get('security.session_timeout', 1800));
        $stmt->execute([
            'user_id' => $userId,
            'token_hash' => hash('sha256', $token),
            'ip' => substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            'agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
            'expires_at' => date('Y-m-d H:i:s', time() + $timeout),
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
        $timeout = max(300, (int)Config::get('security.session_timeout', 1800));
        $update = Database::connection()->prepare('UPDATE user_sessions SET last_activity_at=NOW(), expires_at=:expires_at WHERE id=:id');
        $update->execute(['expires_at'=>date('Y-m-d H:i:s', time()+$timeout),'id'=>(int)$id]);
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
