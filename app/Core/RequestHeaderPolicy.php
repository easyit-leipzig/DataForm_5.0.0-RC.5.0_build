<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class RequestHeaderPolicy
{
    /** @return array{valid:bool,reason:string,count:int,bytes:int} */
    public static function inspect(?array $server = null): array
    {
        $server ??= $_SERVER;
        $count = 0;
        $bytes = 0;
        foreach ($server as $key => $value) {
            $key = (string)$key;
            if (!str_starts_with($key, 'HTTP_') && !in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                continue;
            }
            if (!is_scalar($value) && $value !== null) {
                return ['valid'=>false,'reason'=>'non-scalar-header','count'=>$count,'bytes'=>$bytes];
            }
            $value = (string)$value;
            $name = str_starts_with($key, 'HTTP_') ? substr($key, 5) : $key;
            $name = str_replace('_', '-', $name);
            $count++;
            $bytes += strlen($name) + strlen($value) + 4;
            if ($count > self::maxCount()) return ['valid'=>false,'reason'=>'too-many-headers','count'=>$count,'bytes'=>$bytes];
            if (strlen($name) > self::maxNameLength()) return ['valid'=>false,'reason'=>'header-name-too-long','count'=>$count,'bytes'=>$bytes];
            if (strlen($value) > self::maxValueLength()) return ['valid'=>false,'reason'=>'header-value-too-long','count'=>$count,'bytes'=>$bytes];
            if ($bytes > self::maxTotalBytes()) return ['valid'=>false,'reason'=>'headers-too-large','count'=>$count,'bytes'=>$bytes];
            if (preg_match('/^[A-Z0-9-]+$/', $name) !== 1) return ['valid'=>false,'reason'=>'invalid-header-name','count'=>$count,'bytes'=>$bytes];
            if (preg_match('/[\x00-\x08\x0A-\x1F\x7F]/', $value) === 1) return ['valid'=>false,'reason'=>'invalid-header-value','count'=>$count,'bytes'=>$bytes];
        }
        return ['valid'=>true,'reason'=>'ok','count'=>$count,'bytes'=>$bytes];
    }

    public static function maxCount(): int { return max(16, min(256, (int)Config::get('security.request_header_max_count', 100))); }
    public static function maxTotalBytes(): int { return max(4096, min(131072, (int)Config::get('security.request_header_max_total_bytes', 32768))); }
    public static function maxNameLength(): int { return max(32, min(256, (int)Config::get('security.request_header_max_name_length', 128))); }
    public static function maxValueLength(): int { return max(256, min(32768, (int)Config::get('security.request_header_max_value_length', 8192))); }

    public static function enforce(): void
    {
        $result = self::inspect();
        if ($result['valid']) return;
        if (!headers_sent()) {
            http_response_code(431);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
        }
        echo 'Anfrage-Header sind zu groß oder ungültig.';
        exit;
    }
}
