<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class CookieHeaderPolicy
{
    /** @return array{valid:bool,reason:string,count:int,bytes:int} */
    public static function inspect(?string $header = null): array
    {
        $header ??= (string)($_SERVER['HTTP_COOKIE'] ?? '');
        $bytes = strlen($header);
        if ($header === '') return ['valid'=>true,'reason'=>'ok','count'=>0,'bytes'=>0];
        if ($bytes > self::maxBytes()) return ['valid'=>false,'reason'=>'cookie-header-too-large','count'=>0,'bytes'=>$bytes];
        if (preg_match('/[\x00-\x1F\x7F]/', $header) === 1) return ['valid'=>false,'reason'=>'invalid-cookie-control','count'=>0,'bytes'=>$bytes];
        $seen=[]; $count=0;
        foreach (explode(';', $header) as $part) {
            $part=trim($part);
            if ($part==='') continue;
            $count++;
            if ($count > self::maxCount()) return ['valid'=>false,'reason'=>'too-many-cookies','count'=>$count,'bytes'=>$bytes];
            $pos=strpos($part,'=');
            if ($pos===false) return ['valid'=>false,'reason'=>'cookie-missing-equals','count'=>$count,'bytes'=>$bytes];
            $name=trim(substr($part,0,$pos)); $value=substr($part,$pos+1);
            if ($name==='' || preg_match('/^[!#$%&\'\*+\-.^_`|~0-9A-Za-z]+$/D',$name)!==1) return ['valid'=>false,'reason'=>'invalid-cookie-name','count'=>$count,'bytes'=>$bytes];
            if (strlen($name)>self::maxNameLength()) return ['valid'=>false,'reason'=>'cookie-name-too-long','count'=>$count,'bytes'=>$bytes];
            if (strlen($value)>self::maxValueLength()) return ['valid'=>false,'reason'=>'cookie-value-too-long','count'=>$count,'bytes'=>$bytes];
            $key=strtolower($name);
            if (isset($seen[$key])) return ['valid'=>false,'reason'=>'duplicate-cookie-name','count'=>$count,'bytes'=>$bytes];
            $seen[$key]=true;
        }
        return ['valid'=>true,'reason'=>'ok','count'=>$count,'bytes'=>$bytes];
    }
    public static function maxBytes(): int { return max(1024,min(32768,(int)Config::get('security.cookie_header_max_bytes',8192))); }
    public static function maxCount(): int { return max(8,min(128,(int)Config::get('security.cookie_header_max_count',50))); }
    public static function maxNameLength(): int { return max(16,min(256,(int)Config::get('security.cookie_name_max_length',128))); }
    public static function maxValueLength(): int { return max(128,min(8192,(int)Config::get('security.cookie_value_max_length',4096))); }
    public static function enforce(): void
    {
        $r=self::inspect(); if($r['valid']) return;
        if(!headers_sent()){http_response_code(431);header('Content-Type: text/plain; charset=UTF-8');header('Cache-Control: no-store');}
        echo 'Cookie-Header ist zu groß oder ungültig.'; exit;
    }
}
