<?php
declare(strict_types=1);

use EasyDidak\Modules\Migration\MigrationManager;

return [
    'key' => '20260728_1500_package_rollback',
    'name' => 'Paket-Rollback und Wiederherstellung',
    'description' => 'Erweitert das Installationsprotokoll um Sicherungs- und Rollbackdaten.',
    'up' => static function (PDO $pdo, MigrationManager $migration): void {
        $migration->addColumnIfMissing(
            'dataform_package_installations',
            'backup_json',
            'LONGTEXT NULL'
        );
        $migration->addColumnIfMissing(
            'dataform_package_installations',
            'rollback_token',
            'CHAR(64) NULL'
        );
        $migration->addColumnIfMissing(
            'dataform_package_installations',
            'rolled_back_at',
            'DATETIME NULL'
        );
        $migration->addColumnIfMissing(
            'dataform_package_installations',
            'rollback_result_json',
            'LONGTEXT NULL'
        );
    },
];
