<?php
declare(strict_types=1);
return [
    'version' => '20260730_2300',
    'name' => 'phase23_system_requirements',
    'description' => 'Registriert Phase 23: Systemvoraussetzungen und Diagnosecenter.',
    'up' => static function (PDO $pdo): void {
        $stmt = $pdo->prepare("INSERT INTO app_settings (`key`, `value`) VALUES ('release.phase', '23'), ('release.version', '4.0.0-RC.5.0-pre7') ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)");
        $stmt->execute();
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec("UPDATE app_settings SET `value`='22' WHERE `key`='release.phase'");
        $pdo->exec("UPDATE app_settings SET `value`='4.0.0-RC.5.0-pre6' WHERE `key`='release.version'");
    },
];
