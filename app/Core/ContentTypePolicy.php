<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class ContentTypePolicy
{
    /** @return array{status:int,message:string}|null */
    public static function violation(?string $method = null, ?int $contentLength = null, ?string $contentType = null): ?array
    {
        $method = strtoupper(trim($method ?? (string)($_SERVER['REQUEST_METHOD'] ?? 'GET')));
        if (!in_array($method, self::bodyMethods(), true)) {
            return null;
        }

        $length = $contentLength;
        if ($length === null) {
            $raw = trim((string)($_SERVER['CONTENT_LENGTH'] ?? ''));
            $length = $raw !== '' && ctype_digit($raw) ? (int)$raw : 0;
        }
        if ($length <= 0) {
            return null;
        }

        $header = trim($contentType ?? (string)($_SERVER['CONTENT_TYPE'] ?? ''));
        if ($header === '') {
            return ['status' => 415, 'message' => 'Für diese Anfrage fehlt ein zulässiger Content-Type.'];
        }

        $parts = array_map('trim', explode(';', $header));
        $mediaType = strtolower((string)array_shift($parts));
        if (!in_array($mediaType, self::allowedMediaTypes(), true)) {
            return ['status' => 415, 'message' => 'Der verwendete Content-Type wird nicht unterstützt.'];
        }

        if ($mediaType === 'multipart/form-data') {
            $hasBoundary = false;
            foreach ($parts as $parameter) {
                if (preg_match('/^boundary\s*=\s*(?:"[^"]+"|[^\s;]+)$/i', $parameter) === 1) {
                    $hasBoundary = true;
                    break;
                }
            }
            if (!$hasBoundary) {
                return ['status' => 400, 'message' => 'Multipart-Anfragen benötigen eine gültige Boundary.'];
            }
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
        }

        echo $violation['message'];
        exit;
    }

    /** @return list<string> */
    public static function allowedMediaTypes(): array
    {
        $configured = (string)Config::get(
            'security.allowed_content_types',
            'application/x-www-form-urlencoded,multipart/form-data,application/json'
        );
        $types = [];
        foreach (explode(',', $configured) as $type) {
            $type = strtolower(trim($type));
            if ($type !== '' && preg_match('~^[a-z0-9!#$&^_.+-]+/[a-z0-9!#$&^_.+-]+$~', $type) === 1) {
                $types[$type] = true;
            }
        }

        return array_keys($types ?: [
            'application/x-www-form-urlencoded' => true,
            'multipart/form-data' => true,
            'application/json' => true,
        ]);
    }

    /** @return list<string> */
    public static function bodyMethods(): array
    {
        $configured = (string)Config::get('security.content_type_body_methods', 'POST,PUT,PATCH');
        $methods = [];
        foreach (explode(',', $configured) as $method) {
            $method = strtoupper(trim($method));
            if ($method !== '' && preg_match('/^[A-Z]+$/', $method) === 1) {
                $methods[$method] = true;
            }
        }

        return array_keys($methods ?: ['POST' => true, 'PUT' => true, 'PATCH' => true]);
    }
}
