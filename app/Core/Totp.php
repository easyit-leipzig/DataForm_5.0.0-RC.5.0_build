<?php
declare(strict_types=1);
namespace EasyDidak\Core;

final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    public static function secret(int $bytes=20): string { return self::base32Encode(random_bytes($bytes)); }
    public static function verify(string $secret,string $code,int $window=1): bool {
        $code=preg_replace('/\D/','',$code)??''; if(strlen($code)!==6)return false;
        $counter=(int)floor(time()/30);
        for($i=-$window;$i<=$window;$i++){ if(hash_equals(self::code($secret,$counter+$i),$code)) return true; }
        return false;
    }
    public static function code(string $secret,?int $counter=null): string {
        $counter ??=(int)floor(time()/30); $key=self::base32Decode($secret);
        $bin=pack('N2',($counter>>32)&0xffffffff,$counter&0xffffffff);
        $hash=hash_hmac('sha1',$bin,$key,true); $offset=ord($hash[19])&15;
        $value=((ord($hash[$offset])&127)<<24)|((ord($hash[$offset+1])&255)<<16)|((ord($hash[$offset+2])&255)<<8)|(ord($hash[$offset+3])&255);
        return str_pad((string)($value%1000000),6,'0',STR_PAD_LEFT);
    }
    public static function uri(string $secret,string $username,string $issuer='DataForm'): string {
        return 'otpauth://totp/'.rawurlencode($issuer.':'.$username).'?secret='.rawurlencode($secret).'&issuer='.rawurlencode($issuer).'&digits=6&period=30';
    }
    private static function base32Encode(string $data): string { $bits='';foreach(str_split($data) as $c)$bits.=str_pad(decbin(ord($c)),8,'0',STR_PAD_LEFT);$out='';foreach(str_split($bits,5) as $chunk){$out.=self::ALPHABET[bindec(str_pad($chunk,5,'0'))];}return $out; }
    private static function base32Decode(string $data): string { $data=strtoupper(preg_replace('/[^A-Z2-7]/','',$data)??'');$bits='';foreach(str_split($data) as $c){$p=strpos(self::ALPHABET,$c);if($p===false)continue;$bits.=str_pad(decbin($p),5,'0',STR_PAD_LEFT);} $out='';foreach(str_split($bits,8) as $b){if(strlen($b)===8)$out.=chr(bindec($b));}return $out; }
}
