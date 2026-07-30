<?php
declare(strict_types=1);

use EasyDidak\Modules\Migration\MigrationManager;

return [
    'key' => '20260729_2000_phase20_package_security',
    'name' => 'Phase 20 Paketmanager-Härtung',
    'description' => 'Registriert das gehärtete Paketimportprofil und die Releasekennung.',
    'up' => static function (PDO $pdo, MigrationManager $migration): void {
        $stmt = $pdo->prepare("INSERT INTO app_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_at=CURRENT_TIMESTAMP");
        $stmt->execute(['package_security_profile', 'phase20-v1']);
        $stmt->execute(['database_release', '4.0.0-RC.5.0-pre4']);
    },
];
