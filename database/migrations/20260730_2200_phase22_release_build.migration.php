<?php
declare(strict_types=1);

return [
    'id' => '20260730_2200_phase22_release_build',
    'description' => 'Registriert Phase 22 Build und Veröffentlichung ohne strukturelle Datenbankänderung.',
    'up' => static function (PDO $pdo): void {
        $stmt = $pdo->prepare("INSERT INTO app_settings (`key`, `value`) VALUES ('release_phase', '22') ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
        $stmt->execute();
        $stmt = $pdo->prepare("INSERT INTO app_settings (`key`, `value`) VALUES ('release_version', '4.0.0-RC.5.0-pre6') ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
        $stmt->execute();
    },
    'down' => static function (PDO $pdo): void {
        $stmt = $pdo->prepare("UPDATE app_settings SET `value` = '21' WHERE `key` = 'release_phase'");
        $stmt->execute();
        $stmt = $pdo->prepare("UPDATE app_settings SET `value` = '4.0.0-RC.5.0-pre5' WHERE `key` = 'release_version'");
        $stmt->execute();
    },
];
