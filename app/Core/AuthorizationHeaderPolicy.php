<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class AuthorizationHeaderPolicy
{
    /** @return array{valid:bool,reason:string,scheme:string,bytes:int} */
    public static function inspect(?string $header = null): array
    {
        $header ??= (string)($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        $bytes = strlen($header);
        if ($header === '') return ['valid'=>true,'reason'=>'ok','scheme'=>'','bytes'=>0];
        if ($bytes > self::maxBytes()) return ['valid'=>false,'reason'=>'authorization-too-large','scheme'=>'','bytes'=>$bytes];
        if (preg_match('/[\x00-\x1F\x7F]/', $header) === 1) return ['valid'=>false,'reason'=>'authorization-control-character','scheme'=>'','bytes'=>$bytes];
        if (preg_match('/^([A-Za-z][A-Za-z0-9+.-]*)[ \t]+([^ \t].*)$/D', $header, $m) !== 1) {
            return ['valid'=>false,'reason'=>'authorization-malformed','scheme'=>'','bytes'=>$bytes];
        }
        $scheme = strtolower($m[1]);
        if (!in_array($scheme, self::allowedSchemes(), true)) return ['valid'=>false,'reason'=>'authorization-scheme-not-allowed','scheme'=>$scheme,'bytes'=>$bytes];
        $credentials = $m[2];
        if (str_contains($credentials, ',')) return ['valid'=>false,'reason'=>'authorization-multiple-values','scheme'=>$scheme,'bytes'=>$bytes];
        if ($scheme === 'basic' && base64_decode($credentials, true) === false) return ['valid'=>false,'reason'=>'authorization-basic-invalid','scheme'=>$scheme,'bytes'=>$bytes];
        if ($scheme === 'bearer' && preg_match('/^[A-Za-z0-9\-._~+\/]+=*$/D', $credentials) !== 1) return ['valid'=>false,'reason'=>'authorization-bearer-invalid','scheme'=>$scheme,'bytes'=>$bytes];
        return ['valid'=>true,'reason'=>'ok','scheme'=>$scheme,'bytes'=>$bytes];
    }

    /** @return list<string> */
    public static function allowedSchemes(): array
    {
        $raw=(string)Config::get('security.authorization_allowed_schemes','Basic,Bearer');
        $out=[];
        foreach(explode(',',$raw) as $v){$v=strtolower(trim($v)); if($v!=='' && preg_match('/^[a-z][a-z0-9+.-]*$/D',$v)===1)$out[]=$v;}
        return array_values(array_unique($out ?: ['basic','bearer']));
    }
    public static function maxBytes(): int { return max(256,min(32768,(int)Config::get('security.authorization_header_max_bytes',8192))); }
    public static function enforce(): void
    {
        $r=self::inspect(); if($r['valid']) return;
        unset($_SERVER['HTTP_AUTHORIZATION']);
        if(!headers_sent()){http_response_code(400);header('Content-Type: text/plain; charset=UTF-8');header('Cache-Control: no-store');header('Connection: close');}
        echo 'Authorization-Header ist ungültig.'; exit;
    }
}
