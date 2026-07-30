<?php
declare(strict_types=1);

use EasyDidak\Core\Config;
use EasyDidak\Core\Database;
use EasyDidak\Modules\Migration\MigrationManager;

require dirname(__DIR__, 2) . '/autoload.php';

Config::load(dirname(__DIR__, 2));

$manager = new MigrationManager(
    Database::connection(),
    dirname(__DIR__, 2) . '/database/migrations'
);

$command = $argv[1] ?? 'status';

if ($command === 'status') {
    $status = $manager->status();
    echo "Aktuelle Version: " . ($status['current_version'] ?? 'keine') . PHP_EOL;
    echo "Neueste Version: " . ($status['latest_available'] ?? 'keine') . PHP_EOL;
    foreach ($status['items'] as $item) {
        echo sprintf(
            "[%s] %s – %s\n",
            strtoupper((string)$item['state']),
            $item['key'],
            $item['name']
        );
    }
    exit(0);
}

if ($command === 'migrate') {
    $key = $argv[2] ?? null;
    $results = $manager->migrate($key);
    $failed = false;
    foreach ($results as $result) {
        echo sprintf(
            "[%s] %s – %s\n",
            strtoupper((string)$result['status']),
            $result['key'],
            $result['message']
        );
        if ($result['status'] === 'failed') {
            $failed = true;
        }
    }
    exit($failed ? 1 : 0);
}

fwrite(STDERR, "Verwendung: php database/migrations/migrate.php status|migrate [migration_key]\n");
exit(2);
