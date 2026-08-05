<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class ContentDigestPolicy
{
    /** @return array{valid:bool,reason:string,algorithm:?string,digest:?string} */
    public static function inspect(?array $server = null, ?string $body = null): array
    {
        $server ??= $_SERVER;
        $enabled = filter_var(Config::get('security.content_digest_enabled', true), FILTER_VALIDATE_BOOL);
        $required = filter_var(Config::get('security.content_digest_required', false), FILTER_VALIDATE_BOOL);
        $rawModern = trim((string)($server['HTTP_CONTENT_DIGEST'] ?? ''));
        $rawLegacy = trim((string)($server['HTTP_DIGEST'] ?? ''));
        $method = strtoupper((string)($server['REQUEST_METHOD'] ?? 'GET'));
        $length = max(0, (int)($server['CONTENT_LENGTH'] ?? $server['HTTP_CONTENT_LENGTH'] ?? 0));

        if (!$enabled) {
            return ['valid' => $rawModern === '' && $rawLegacy === '', 'reason' => $rawModern === '' && $rawLegacy === '' ? 'disabled-absent' : 'disabled', 'algorithm' => null, 'digest' => null];
        }
        if ($rawModern !== '' && $rawLegacy !== '') {
            return ['valid' => false, 'reason' => 'conflicting-headers', 'algorithm' => null, 'digest' => null];
        }
        $raw = $rawModern !== '' ? $rawModern : $rawLegacy;
        if ($raw === '') {
            $bodyMethod = in_array($method, ['POST','PUT','PATCH'], true);
            if ($required && $bodyMethod && $length > 0) {
                return ['valid' => false, 'reason' => 'required', 'algorithm' => null, 'digest' => null];
            }
            return ['valid' => true, 'reason' => 'absent', 'algorithm' => null, 'digest' => null];
        }
        $maxBytes = max(64, min(4096, (int)Config::get('security.content_digest_max_bytes', 512)));
        if (strlen($raw) > $maxBytes) return ['valid'=>false,'reason'=>'header-too-large','algorithm'=>null,'digest'=>null];
        if (preg_match('/[\x00-\x1F\x7F\r\n]/', $raw) === 1) return ['valid'=>false,'reason'=>'control-character','algorithm'=>null,'digest'=>null];
        if (str_contains($raw, ',')) return ['valid'=>false,'reason'=>'multiple-digests','algorithm'=>null,'digest'=>null];

        $algorithm = null; $encoded = null;
        if ($rawModern !== '') {
            if (preg_match('/^([a-z0-9-]+)=:([A-Za-z0-9+\/=]+):$/i', $raw, $m) !== 1) return ['valid'=>false,'reason'=>'invalid-syntax','algorithm'=>null,'digest'=>null];
            $algorithm = strtolower($m[1]); $encoded = $m[2];
        } else {
            if (preg_match('/^([a-z0-9-]+)=([A-Za-z0-9+\/=]+)$/i', $raw, $m) !== 1) return ['valid'=>false,'reason'=>'invalid-syntax','algorithm'=>null,'digest'=>null];
            $algorithm = strtolower($m[1]); $encoded = $m[2];
        }
        $allowed = array_values(array_filter(array_map(static fn(string $v): string => strtolower(trim($v)), explode(',', (string)Config::get('security.content_digest_allowed_algorithms', 'sha-256,sha-512')))));
        if (!in_array($algorithm, $allowed, true)) return ['valid'=>false,'reason'=>'unsupported-algorithm','algorithm'=>$algorithm,'digest'=>$encoded];
        $decoded = base64_decode($encoded, true);
        if ($decoded === false) return ['valid'=>false,'reason'=>'invalid-base64','algorithm'=>$algorithm,'digest'=>$encoded];
        $expectedLength = $algorithm === 'sha-256' ? 32 : ($algorithm === 'sha-512' ? 64 : 0);
        if ($expectedLength === 0 || strlen($decoded) !== $expectedLength) return ['valid'=>false,'reason'=>'invalid-digest-length','algorithm'=>$algorithm,'digest'=>$encoded];
        if ($body !== null) {
            $phpAlgo = str_replace('-', '', $algorithm);
            $actual = hash($phpAlgo, $body, true);
            if (!hash_equals($actual, $decoded)) return ['valid'=>false,'reason'=>'digest-mismatch','algorithm'=>$algorithm,'digest'=>$encoded];
        }
        return ['valid'=>true,'reason'=>'ok','algorithm'=>$algorithm,'digest'=>$encoded];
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
        echo 'Ungültiger Content-Digest-Header.';
        exit;
    }
}
