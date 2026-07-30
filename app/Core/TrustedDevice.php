<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use PDO;
use Throwable;

final class TrustedDevice
{
    private const COOKIE = 'dataform_trusted_2fa';

    public static function validForUser(int $userId): bool
    {
        $raw = (string)($_COOKIE[self::COOKIE] ?? '');
        if ($raw === '' || !str_contains($raw, '.')) return false;
        [$selector, $validator] = explode('.', $raw, 2);
        if (!preg_match('/^[a-f0-9]{24}$/', $selector) || !preg_match('/^[a-f0-9]{64}$/', $validator)) return false;

        try {
            $stmt = Database::connection()->prepare(
                'SELECT id, token_hash FROM user_trusted_devices
                 WHERE user_id=:uid AND selector=:selector AND revoked_at IS NULL AND expires_at>NOW() LIMIT 1'
            );
            $stmt->execute(['uid'=>$userId,'selector'=>$selector]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row) || !hash_equals((string)$row['token_hash'], hash('sha256', $validator))) return false;
            Database::connection()->prepare('UPDATE user_trusted_devices SET last_used_at=NOW() WHERE id=:id')->execute(['id'=>$row['id']]);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function issue(int $userId): bool
    {
        $profile = SecurityProfile::effective(self::securityLevel($userId));
        $days = (int)$profile['trusted_device_days'];
        if ($days <= 0) return false;
        $selector = bin2hex(random_bytes(12));
        $validator = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + $days * 86400);
        $stmt = Database::connection()->prepare(
            'INSERT INTO user_trusted_devices(user_id,selector,token_hash,device_label,ip_address,user_agent,expires_at,last_used_at)
             VALUES(:uid,:selector,:hash,:label,:ip,:ua,:expires,NOW())'
        );
        $stmt->execute([
            'uid'=>$userId,'selector'=>$selector,'hash'=>hash('sha256',$validator),
            'label'=>self::deviceLabel(),'ip'=>substr((string)($_SERVER['REMOTE_ADDR']??''),0,45),
            'ua'=>substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,500),'expires'=>$expires,
        ]);
        self::setCookie($selector.'.'.$validator, time() + $days * 86400);
        return true;
    }

    public static function forgetCurrent(): void
    {
        $raw=(string)($_COOKIE[self::COOKIE]??'');
        if (str_contains($raw,'.')) {
            [$selector]=explode('.',$raw,2);
            if (preg_match('/^[a-f0-9]{24}$/',$selector)) {
                Database::connection()->prepare('UPDATE user_trusted_devices SET revoked_at=NOW() WHERE selector=:selector')->execute(['selector'=>$selector]);
            }
        }
        self::setCookie('', time()-3600);
    }

    public static function revoke(int $userId, int $deviceId): void
    {
        Database::connection()->prepare('UPDATE user_trusted_devices SET revoked_at=NOW() WHERE id=:id AND user_id=:uid')->execute(['id'=>$deviceId,'uid'=>$userId]);
    }

    public static function revokeAll(int $userId): void
    {
        Database::connection()->prepare('UPDATE user_trusted_devices SET revoked_at=NOW() WHERE user_id=:uid AND revoked_at IS NULL')->execute(['uid'=>$userId]);
        self::forgetCurrent();
    }

    public static function allowedDays(int $userId): int
    {
        return (int)SecurityProfile::effective(self::securityLevel($userId))['trusted_device_days'];
    }

    private static function securityLevel(int $userId): string
    {
        $stmt = Database::connection()->prepare('SELECT security_level FROM users WHERE id=:id LIMIT 1');
        $stmt->execute(['id'=>$userId]);
        return SecurityProfile::normalize((string)($stmt->fetchColumn() ?: 'standard'));
    }

    private static function setCookie(string $value, int $expires): void
    {
        setcookie(self::COOKIE,$value,[
            'expires'=>$expires,'path'=>'/','secure'=>self::isHttps(),'httponly'=>true,'samesite'=>'Lax'
        ]);
        if ($value==='') unset($_COOKIE[self::COOKIE]); else $_COOKIE[self::COOKIE]=$value;
    }

    private static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off') || (string)($_SERVER['SERVER_PORT']??'')==='443';
    }

    private static function deviceLabel(): string
    {
        $ua=(string)($_SERVER['HTTP_USER_AGENT']??'Unbekanntes Gerät');
        foreach (['Edg'=>'Edge','Firefox'=>'Firefox','Chrome'=>'Chrome','Safari'=>'Safari'] as $needle=>$name) {
            if (stripos($ua,$needle)!==false) return $name;
        }
        return 'Browsergerät';
    }
}
