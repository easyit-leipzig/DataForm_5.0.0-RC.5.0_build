<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$lockFile = $root . '/storage/installed.lock';
if (is_file($lockFile)) {
    http_response_code(403);
    exit('Die Installation ist gesperrt. Entfernen Sie storage/installed.lock nur für eine bewusst geplante Neuinstallation.');
}

session_name('easy_didak_installer');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Strict']);
session_start();
$_SESSION['_installer_csrf'] ??= bin2hex(random_bytes(32));
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string)$_SESSION['_installer_csrf'], (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(403);
        $error = 'Ungültiges Sicherheitstoken.';
    } else {
        $host = trim((string)($_POST['host'] ?? '127.0.0.1'));
        $port = (int)($_POST['port'] ?? 3306);
        $databaseInput = (string)($_POST['database'] ?? 'easy_didak');
        $database = preg_match('/\A[A-Za-z][A-Za-z0-9_]{0,63}\z/', $databaseInput) ? $databaseInput : '';
        $username = trim((string)($_POST['username'] ?? 'root'));
        $password = (string)($_POST['password'] ?? '');
        $adminUsername = trim((string)($_POST['admin_username'] ?? 'admin'));
        $adminPassword = (string)($_POST['admin_password'] ?? '');
        $adminPasswordConfirm = (string)($_POST['admin_password_confirm'] ?? '');

        try {
            if ($database === '') {
                throw new RuntimeException('Der Datenbankname ist ungültig.');
            }
            if (!preg_match('/\A[A-Za-z0-9._-]{3,100}\z/', $adminUsername)) {
                throw new RuntimeException('Der Administratorname ist ungültig.');
            }
            if (strlen($adminPassword) < 12 || $adminPassword !== $adminPasswordConfirm) {
                throw new RuntimeException('Das Administratorpasswort muss mindestens 12 Zeichen lang sein und übereinstimmen.');
            }

            $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `{$database}`");
            $schema = file_get_contents($root . '/database/schema.sql');
            if ($schema === false) {
                throw new RuntimeException('schema.sql konnte nicht gelesen werden.');
            }
            $pdo->exec($schema);
            $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role, active) VALUES (:username, :password_hash, 'admin', 1) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash), role='admin', active=1");
            $stmt->execute(['username'=>$adminUsername, 'password_hash'=>password_hash($adminPassword, PASSWORD_DEFAULT)]);

            $env = file_get_contents($root . '/.env.example');
            if ($env === false) {
                throw new RuntimeException('.env.example konnte nicht gelesen werden.');
            }
            $replace = [
                '/^DB_HOST=.*$/m' => 'DB_HOST=' . $host,
                '/^DB_PORT=.*$/m' => 'DB_PORT=' . $port,
                '/^DB_DATABASE=.*$/m' => 'DB_DATABASE=' . $database,
                '/^DB_USERNAME=.*$/m' => 'DB_USERNAME=' . $username,
                '/^DB_PASSWORD=.*$/m' => 'DB_PASSWORD=' . str_replace(["\r","\n"], '', $password),
            ];
            $env = preg_replace(array_keys($replace), array_values($replace), $env);
            if (file_put_contents($root . '/.env', $env, LOCK_EX) === false) {
                throw new RuntimeException('.env konnte nicht geschrieben werden.');
            }
            if (!is_dir($root . '/storage') && !mkdir($root . '/storage', 0770, true) && !is_dir($root . '/storage')) {
                throw new RuntimeException('Storage-Verzeichnis konnte nicht angelegt werden.');
            }
            file_put_contents($lockFile, json_encode(['installed_at'=>date(DATE_ATOM),'database'=>$database], JSON_PRETTY_PRINT), LOCK_EX);
            $_SESSION['_installer_csrf'] = bin2hex(random_bytes(32));
            $message = 'Installation abgeschlossen. Der Installer ist nun gesperrt. Sie können sich mit dem angelegten Administrator anmelden.';
        } catch (Throwable $e) {
            error_log('DataForm-Installation fehlgeschlagen: ' . $e->getMessage());
            $error = 'Die Installation konnte nicht abgeschlossen werden. Prüfen Sie Eingaben, Datenbankrechte und Serverprotokoll.';
        }
    }
}
?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>easyDidak installieren</title><link rel="stylesheet" href="../assets/css/app.css"></head>
<body><main class="container"><h1>Installationsassistent</h1>
<p>Dieser Assistent legt Datenbank, Grundtabellen und den ersten Administrator an. Anschließend wird die Installation automatisch gesperrt.</p>
<?php if ($message): ?><div class="notice success"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><p><a class="button" href="../login">Zur Anmeldung</a></p><?php else: ?>
<?php if ($error): ?><div class="notice error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="_csrf" value="<?= htmlspecialchars((string)$_SESSION['_installer_csrf'], ENT_QUOTES, 'UTF-8') ?>">
<h2>Datenbank</h2>
<label>Host<input name="host" value="127.0.0.1" required></label>
<label>Port<input name="port" type="number" min="1" max="65535" value="3306" required></label>
<label>Datenbank<input name="database" value="easy_didak" pattern="[A-Za-z][A-Za-z0-9_]{0,63}" required></label>
<label>Datenbankbenutzer<input name="username" value="root" required></label>
<label>Datenbankpasswort<input name="password" type="password"></label>
<h2>Erster Administrator</h2>
<label>Benutzername<input name="admin_username" value="admin" minlength="3" maxlength="100" required></label>
<label>Passwort<input name="admin_password" type="password" minlength="12" autocomplete="new-password" required></label>
<label>Passwort wiederholen<input name="admin_password_confirm" type="password" minlength="12" autocomplete="new-password" required></label>
<button type="submit">Installation sicher ausführen</button>
</form><?php endif; ?><p><a href="../">Zur Startseite</a></p></main></body></html>
