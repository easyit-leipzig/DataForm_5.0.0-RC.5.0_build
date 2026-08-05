<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class RequestSecurityPolicy
{
    /** @return array{status:int,message:string,allow:string}|null */
    public static function violation(?string $method = null, ?int $contentLength = null): ?array
    {
        $method = strtoupper(trim($method ?? (string)($_SERVER['REQUEST_METHOD'] ?? 'GET')));
        $allowed = self::allowedMethods();

        if ($method === '' || !in_array($method, $allowed, true)) {
            return [
                'status' => 405,
                'message' => 'Die verwendete HTTP-Methode ist nicht zulässig.',
                'allow' => implode(', ', $allowed),
            ];
        }

        $length = $contentLength;
        if ($length === null) {
            $raw = trim((string)($_SERVER['CONTENT_LENGTH'] ?? ''));
            $length = $raw !== '' && ctype_digit($raw) ? (int)$raw : 0;
        }
        if ($length < 0) {
            $length = 0;
        }

        $maximum = self::maximumBodyBytes();
        if ($maximum > 0 && $length > $maximum) {
            return [
                'status' => 413,
                'message' => 'Der übertragene Anfrageinhalt ist zu groß.',
                'allow' => implode(', ', $allowed),
            ];
        }

        return null;
    }

    public static function enforce(): void
    {
        $violation = self::violation();
        if ($violation === null) {
            return;
        }

        if (!headers_sent()) {
            http_response_code($violation['status']);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
            if ($violation['status'] === 405) {
                header('Allow: ' . $violation['allow']);
            }
        }

        echo $violation['message'];
        exit;
    }

    /** @return list<string> */
    public static function allowedMethods(): array
    {
        $configured = (string)Config::get('security.allowed_http_methods', 'GET,POST,HEAD');
        $methods = [];
        foreach (explode(',', $configured) as $method) {
            $method = strtoupper(trim($method));
            if ($method !== '' && preg_match('/^[A-Z]+$/', $method) === 1) {
                $methods[$method] = true;
            }
        }

        return array_keys($methods ?: ['GET' => true, 'POST' => true, 'HEAD' => true]);
    }

    public static function maximumBodyBytes(): int
    {
        return max(0, min(1073741824, (int)Config::get('security.request_max_body_bytes', 10485760)));
    }
}
