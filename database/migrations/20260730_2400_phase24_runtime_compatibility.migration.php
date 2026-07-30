<?php
declare(strict_types=1);
return [
    'version' => '20260730_2400',
    'name' => 'phase24_runtime_compatibility',
    'description' => 'Registriert Phase 24: Betriebs- und Kompatibilitätsabsicherung.',
    'up' => static function (PDO $pdo): void {
        $stmt = $pdo->prepare("INSERT INTO app_settings (`key`, `value`) VALUES ('release.phase', '24'), ('release.version', '4.0.0-RC.5.0-pre8') ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)");
        $stmt->execute();
    },
    'down' => static function (PDO $pdo): void {
        $pdo->exec("UPDATE app_settings SET `value`='23' WHERE `key`='release.phase'");
        $pdo->exec("UPDATE app_settings SET `value`='4.0.0-RC.5.0-pre7' WHERE `key`='release.version'");
    },
];
