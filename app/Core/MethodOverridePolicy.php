<?php
declare(strict_types=1);

namespace EasyDidak\Core;

final class MethodOverridePolicy
{
    /** @return array{valid:bool,reason:string,effective_method:string,source:?string} */
    public static function inspect(?array $server = null, ?array $query = null, ?array $post = null): array
    {
        $server ??= $_SERVER;
        $query ??= $_GET;
        $post ??= $_POST;

        $original = strtoupper(trim((string)($server['REQUEST_METHOD'] ?? 'GET')));
        $headers = [
            'x-http-method-override' => $server['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? null,
            'x-method-override' => $server['HTTP_X_METHOD_OVERRIDE'] ?? null,
            'x-http-method' => $server['HTTP_X_HTTP_METHOD'] ?? null,
        ];
        $candidates = [];
        foreach ($headers as $source => $value) {
            if ($value === null || $value === '') { continue; }
            if (!is_scalar($value)) {
                return ['valid'=>false,'reason'=>'non-scalar-method-override','effective_method'=>$original,'source'=>$source];
            }
            $candidates[$source] = strtoupper(trim((string)$value));
        }
        foreach (['_method', 'method_override'] as $key) {
            foreach (['query' => $query, 'body' => $post] as $scope => $data) {
                if (!array_key_exists($key, $data)) { continue; }
                $value = $data[$key];
                if (!is_scalar($value)) {
                    return ['valid'=>false,'reason'=>'non-scalar-method-override','effective_method'=>$original,'source'=>$scope . ':' . $key];
                }
                $candidates[$scope . ':' . $key] = strtoupper(trim((string)$value));
            }
        }

        if ($candidates === []) {
            return ['valid'=>true,'reason'=>'ok','effective_method'=>$original,'source'=>null];
        }
        $unique = array_values(array_unique(array_values($candidates)));
        if (count($unique) !== 1) {
            return ['valid'=>false,'reason'=>'conflicting-method-overrides','effective_method'=>$original,'source'=>implode(',', array_keys($candidates))];
        }
        $target = $unique[0];
        if (preg_match('/^[A-Z]+$/', $target) !== 1) {
            return ['valid'=>false,'reason'=>'invalid-method-override','effective_method'=>$original,'source'=>array_key_first($candidates)];
        }
        if (!self::enabled()) {
            return ['valid'=>false,'reason'=>'method-override-disabled','effective_method'=>$original,'source'=>array_key_first($candidates)];
        }
        if ($original !== 'POST') {
            return ['valid'=>false,'reason'=>'method-override-requires-post','effective_method'=>$original,'source'=>array_key_first($candidates)];
        }
        if (!in_array($target, self::allowedTargets(), true)) {
            return ['valid'=>false,'reason'=>'method-override-target-not-allowed','effective_method'=>$original,'source'=>array_key_first($candidates)];
        }
        return ['valid'=>true,'reason'=>'override-applied','effective_method'=>$target,'source'=>array_key_first($candidates)];
    }

    public static function enforce(): void
    {
        $result = self::inspect();
        if ($result['valid']) {
            $_SERVER['REQUEST_METHOD'] = $result['effective_method'];
            return;
        }
        if (!headers_sent()) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store');
            header('Connection: close');
        }
        echo 'Ungültige HTTP-Methodenüberschreibung.';
        exit;
    }

    public static function enabled(): bool
    {
        return filter_var(Config::get('security.method_override_enabled', false), FILTER_VALIDATE_BOOL);
    }

    /** @return list<string> */
    public static function allowedTargets(): array
    {
        $configured = (string)Config::get('security.method_override_allowed_targets', 'PUT,PATCH,DELETE');
        $targets = [];
        foreach (explode(',', $configured) as $target) {
            $target = strtoupper(trim($target));
            if ($target !== '' && preg_match('/^[A-Z]+$/', $target) === 1) {
                $targets[$target] = true;
            }
        }
        return array_keys($targets ?: ['PUT'=>true,'PATCH'=>true,'DELETE'=>true]);
    }
}
