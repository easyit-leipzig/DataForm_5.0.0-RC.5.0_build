<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class RequestFramingPolicy
{
    /** @return array{valid:bool,reason:string,content_length:?int} */
    public static function inspect(?array $server = null): array
    {
        $server ??= $_SERVER;
        $transferEncoding = trim((string)($server['HTTP_TRANSFER_ENCODING'] ?? $server['TRANSFER_ENCODING'] ?? ''));
        $contentLength = $server['CONTENT_LENGTH'] ?? null;
        $httpContentLength = $server['HTTP_CONTENT_LENGTH'] ?? null;

        if ($transferEncoding !== '') {
            return ['valid'=>false,'reason'=>'transfer-encoding-not-allowed','content_length'=>null];
        }
        if ($contentLength !== null && $httpContentLength !== null && (string)$contentLength !== (string)$httpContentLength) {
            return ['valid'=>false,'reason'=>'conflicting-content-length','content_length'=>null];
        }
        $raw = $contentLength ?? $httpContentLength;
        if ($raw === null || $raw === '') {
            return ['valid'=>true,'reason'=>'ok','content_length'=>null];
        }
        if (!is_scalar($raw)) {
            return ['valid'=>false,'reason'=>'non-scalar-content-length','content_length'=>null];
        }
        $raw = trim((string)$raw);
        if (str_contains($raw, ',') || preg_match('/^[0-9]+$/', $raw) !== 1) {
            return ['valid'=>false,'reason'=>'invalid-content-length','content_length'=>null];
        }
        $length = filter_var($raw, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
        if ($length === false) {
            return ['valid'=>false,'reason'=>'content-length-out-of-range','content_length'=>null];
        }
        return ['valid'=>true,'reason'=>'ok','content_length'=>(int)$length];
    }

    public static function enforce(): void
    {
        $result = self::inspect();
        if ($result['valid']) return;
        if (!headers_sent()) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
            header('Connection: close');
        }
        echo 'Ungültige HTTP-Anfragenrahmung.';
        exit;
    }
}
