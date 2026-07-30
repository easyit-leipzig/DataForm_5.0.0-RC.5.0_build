<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $column=$pdo->query("SHOW COLUMNS FROM users LIKE 'security_level'")->fetchAll(PDO::FETCH_ASSOC);
    if (!$column) {
        $pdo->exec("ALTER TABLE users ADD COLUMN security_level VARCHAR(20) NOT NULL DEFAULT 'standard' AFTER role");
    }
    $pdo->exec("UPDATE users SET security_level='standard' WHERE security_level IS NULL OR security_level NOT IN ('basic','standard','enhanced','critical')");
    $pdo->exec("UPDATE users SET security_level='enhanced', force_2fa=1 WHERE role='admin' AND security_level='basic'");
    $pdo->exec("UPDATE users SET force_2fa=1 WHERE security_level IN ('enhanced','critical')");
};
