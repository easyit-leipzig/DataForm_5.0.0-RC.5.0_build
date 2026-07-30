<!doctype html>
<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
<link rel="stylesheet" href="<?= htmlspecialchars((defined('BASE_URL') ? BASE_URL : '') . '/assets/css/app.css?v=18', ENT_QUOTES, 'UTF-8') ?>">
</head><body><main class="container" style="max-width:560px">
<header class="page-header"><h1>DataForm-Anmeldung</h1><p class="page-intro">Der Administrationsbereich ist rollenbasiert geschützt.</p></header>
<?php if (!empty($error)): ?><div class="notice error"><?= htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<form method="post" action="<?= htmlspecialchars((defined('BASE_URL') ? BASE_URL : '') . '/login', ENT_QUOTES, 'UTF-8') ?>" autocomplete="on">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars(\EasyDidak\Core\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<label>Benutzername<input name="username" maxlength="100" autocomplete="username" required autofocus></label>
<label>Passwort<input name="password" type="password" autocomplete="current-password" required></label>
<button type="submit">Anmelden</button>
</form><p><a href="<?= htmlspecialchars((defined('BASE_URL') ? BASE_URL : '') . '/', ENT_QUOTES, 'UTF-8') ?>">Zur Startseite</a></p>
</main></body></html>
