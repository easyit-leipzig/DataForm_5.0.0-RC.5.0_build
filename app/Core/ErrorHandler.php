<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use Throwable;

final class ErrorHandler
{
    public static function register(): void
    {
        ErrorDisclosurePolicy::applyRuntimeSettings();
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(static function (Throwable $e): void {
            $requestId = ErrorDisclosurePolicy::requestId();
            Logger::error('Unbehandelte Ausnahme', [
                'request_id' => $requestId,
                'type' => $e::class,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'request_uri' => $_SERVER['REQUEST_URI'] ?? null,
                'method' => $_SERVER['REQUEST_METHOD'] ?? null,
            ]);

            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: text/html; charset=UTF-8');
                header('X-Request-ID: ' . $requestId);
            }

            $debug = (bool)Config::get('app.debug', false);
            View::render('errors/500', [
                'title' => 'Interner Fehler',
                'message' => $debug ? $e->getMessage() : 'Die Anfrage konnte nicht verarbeitet werden. Referenz: ' . $requestId,
                'debug' => $debug,
                'exception' => $e,
            ]);
        });
    }

    public static function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        foreach (BrowserIsolationPolicy::headers() as $name => $value) {
            header($name . ': ' . $value, true);
        }
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
        if (HttpsPolicy::hstsEnabled()) {
            header('Strict-Transport-Security: ' . HttpsPolicy::hstsHeaderValue());
        }
    }
}
