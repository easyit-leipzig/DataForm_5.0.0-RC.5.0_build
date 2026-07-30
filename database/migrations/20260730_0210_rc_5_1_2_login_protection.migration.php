<?php
declare(strict_types=1);

return new class {
    public function up(PDO $pdo): void
    {
        $columns = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
        $add = static function (string $name, string $sql) use ($pdo, &$columns): void {
            if (!in_array($name, $columns, true)) {
                $pdo->exec($sql);
                $columns[] = $name;
            }
        };
        $add('failed_login_attempts', "ALTER TABLE users ADD COLUMN failed_login_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER active");
        $add('locked_until', "ALTER TABLE users ADD COLUMN locked_until DATETIME NULL AFTER failed_login_attempts");
        $add('last_failed_login_at', "ALTER TABLE users ADD COLUMN last_failed_login_at DATETIME NULL AFTER locked_until");
        $add('password_changed_at', "ALTER TABLE users ADD COLUMN password_changed_at DATETIME NULL AFTER last_failed_login_at");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('ALTER TABLE users DROP COLUMN IF EXISTS password_changed_at');
        $pdo->exec('ALTER TABLE users DROP COLUMN IF EXISTS last_failed_login_at');
        $pdo->exec('ALTER TABLE users DROP COLUMN IF EXISTS locked_until');
        $pdo->exec('ALTER TABLE users DROP COLUMN IF EXISTS failed_login_attempts');
    }
};
