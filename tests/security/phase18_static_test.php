<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$checks = [
    'Auth-Kern vorhanden' => is_file($root . '/app/Core/Auth.php'),
    'Audit-Log vorhanden' => is_file($root . '/app/Core/AuditLog.php'),
    'Login-Controller vorhanden' => is_file($root . '/app/Controllers/AuthController.php'),
    'Loginroute registriert' => str_contains((string)file_get_contents($root . '/index.php'), "'/login'"),
    'Logoutroute registriert' => str_contains((string)file_get_contents($root . '/index.php'), "'/logout'"),
    'Adminschutz zentral' => str_contains((string)file_get_contents($root . '/app/Core/Router.php'), "str_starts_with(\$path, '/admin')"),
    'Installer-Lock vorhanden' => str_contains((string)file_get_contents($root . '/install/index.php'), 'installed.lock'),
    'Produktionsdebug deaktiviert' => str_contains((string)file_get_contents($root . '/.env.example'), 'APP_DEBUG=false'),
    'Auditmigration vorhanden' => is_file($root . '/database/migrations/20260729_1800_phase18_security_foundation.migration.php'),
];
$failed = array_keys(array_filter($checks, static fn(bool $ok): bool => !$ok));
echo json_encode(['checks'=>$checks,'status'=>$failed === [] ? 'passed':'failed'], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) . PHP_EOL;
exit($failed === [] ? 0 : 1);
