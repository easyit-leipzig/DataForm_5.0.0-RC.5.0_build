<?php
declare(strict_types=1);

return [
    'id' => '20260729_2100_phase21_rc_acceptance',
    'description' => 'Registriert Phase 21 RC-Gesamtabnahme ohne strukturelle Datenbankänderung.',
    'up' => static function (PDO $pdo): void {
        $stmt = $pdo->prepare("INSERT INTO app_settings (`key`, `value`) VALUES ('release_phase', '21') ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
        $stmt->execute();
    },
    'down' => static function (PDO $pdo): void {
        $stmt = $pdo->prepare("UPDATE app_settings SET `value` = '20' WHERE `key` = 'release_phase'");
        $stmt->execute();
    },
];
