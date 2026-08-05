<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class AcceptLanguagePolicy
{
    /** @return array{valid:bool,reason:string,languages:array<string,float>} */
    public static function inspect(?string $header = null): array
    {
        $header ??= trim((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
        if ($header === '') {
            return ['valid' => true, 'reason' => 'absent', 'languages' => []];
        }
        $maxBytes = max(64, min(4096, (int)Config::get('security.accept_language_max_bytes', 512)));
        if (strlen($header) > $maxBytes) return ['valid'=>false,'reason'=>'header-too-large','languages'=>[]];
        if (preg_match('/[\x00-\x1F\x7F\r\n]/', $header) === 1) return ['valid'=>false,'reason'=>'control-character','languages'=>[]];
        $parts = array_map('trim', explode(',', $header));
        $maxRanges = max(1, min(64, (int)Config::get('security.accept_language_max_ranges', 16)));
        if (count($parts) > $maxRanges) return ['valid'=>false,'reason'=>'too-many-ranges','languages'=>[]];
        $languages=[];
        foreach ($parts as $part) {
            if ($part === '') return ['valid'=>false,'reason'=>'empty-range','languages'=>$languages];
            $segments=array_map('trim', explode(';', $part));
            $range=strtolower((string)array_shift($segments));
            if (preg_match('/^(?:\*|[a-z]{1,8}(?:-[a-z0-9]{1,8})*)$/iD',$range)!==1) return ['valid'=>false,'reason'=>'invalid-range','languages'=>$languages];
            if (isset($languages[$range])) return ['valid'=>false,'reason'=>'duplicate-range','languages'=>$languages];
            $q=1.0;
            foreach($segments as $parameter){
                if(preg_match('/^q=(0(?:\.\d{0,3})?|1(?:\.0{0,3})?)$/iD',$parameter,$m)!==1) return ['valid'=>false,'reason'=>'invalid-parameter','languages'=>$languages];
                $q=(float)$m[1];
            }
            $languages[$range]=$q;
        }
        return ['valid'=>true,'reason'=>'ok','languages'=>$languages];
    }

    /** @return list<string> */
    public static function supportedLanguages(): array
    {
        $raw=(string)Config::get('security.accept_language_supported','de,en'); $out=[];
        foreach(explode(',',$raw) as $v){$v=strtolower(trim($v)); if($v!==''&&preg_match('/^[a-z]{1,8}(?:-[a-z0-9]{1,8})*$/iD',$v)===1)$out[]=$v;}
        return array_values(array_unique($out));
    }

    public static function preferred(?string $header = null): ?string
    {
        $r=self::inspect($header); if(!$r['valid']) return null;
        $supported=self::supportedLanguages(); if($r['languages']===[]) return $supported[0]??null;
        arsort($r['languages'], SORT_NUMERIC);
        foreach($r['languages'] as $range=>$q){ if($q<=0)continue; if($range==='*')return $supported[0]??null; foreach($supported as $s){if($s===$range||str_starts_with($s,$range.'-')||str_starts_with($range,$s.'-'))return $s;}}
        return null;
    }

    public static function enforce(): void
    {
        $r=self::inspect(); if($r['valid']) return;
        if(!headers_sent()){http_response_code(400); header('Content-Type: text/plain; charset=UTF-8'); header('Cache-Control: no-store'); header('Vary: Accept-Language');}
        echo 'Ungültiger Accept-Language-Header.'; exit;
    }
}
