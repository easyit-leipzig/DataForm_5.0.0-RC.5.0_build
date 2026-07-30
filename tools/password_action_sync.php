<?php
declare(strict_types=1);

use EasyDidak\Core\PasswordPolicy;

$root = dirname(__DIR__);
require $root . '/autoload.php';

try {
    $result = PasswordPolicy::synchronizeExpiredActions(null, null, 'cli');
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    exit(1);
}
