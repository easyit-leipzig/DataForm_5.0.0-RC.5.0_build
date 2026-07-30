<?php
$base=defined('BASE_URL')?BASE_URL:'';
$profile=\EasyDidak\Core\PasswordPolicy::profile((string)($user['security_level']??'standard'));
?><!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=htmlspecialchars($title)?></title><link rel="stylesheet" href="<?=htmlspecialchars($base.'/assets/css/app.css?v=23')?>"></head><body><main class="container"><h1>Passwort ändern</h1>
<?php if($error!==''):?><div class="card error"><?=htmlspecialchars($error)?></div><?php endif;?>
<section class="card"><p>Für die Sicherheitsstufe <strong><?=htmlspecialchars((string)$profile['label'])?></strong> gelten mindestens <?= (int)$profile['password_min_length'] ?> Zeichen. Die letzten <?= (int)$profile['password_history_count'] ?> Passwörter dürfen nicht wiederverwendet werden.</p>
<form method="post" action="<?=htmlspecialchars($base.'/account/password')?>"><input type="hidden" name="_csrf" value="<?=htmlspecialchars($csrf)?>">
<label>Bisheriges Passwort<input type="password" name="current_password" required autocomplete="current-password"></label>
<label>Neues Passwort<input type="password" name="new_password" required minlength="<?=(int)$profile['password_min_length']?>" autocomplete="new-password"></label>
<label>Neues Passwort wiederholen<input type="password" name="confirm_password" required minlength="<?=(int)$profile['password_min_length']?>" autocomplete="new-password"></label>
<p><button class="button" type="submit">Passwort speichern</button></p></form></section></main></body></html>
