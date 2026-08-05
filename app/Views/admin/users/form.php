<?php
$base=defined('BASE_URL')?BASE_URL:'';
$edit=$mode==='edit';
$levels=[
 'basic'=>'Basis – Standardpasswort, optionale 2FA',
 'standard'=>'Standard – empfohlene Kontosicherheit',
 'enhanced'=>'Erhöht – 2FA verpflichtend',
 'critical'=>'Kritisch – 2FA verpflichtend, besonders schützenswert',
];
?><!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=htmlspecialchars($title)?></title><link rel="stylesheet" href="<?=htmlspecialchars($base.'/assets/css/app.css?v=22')?>"></head><body><main class="container">
<p><a href="<?=htmlspecialchars($base.'/admin/users')?>">← Benutzerverwaltung</a></p><h1><?=htmlspecialchars($title)?></h1>
<?php if($error!==''):?><div class="card error"><?=htmlspecialchars($error)?></div><?php endif;?>
<form class="card" method="post" action="<?=htmlspecialchars($base.($edit?'/admin/users/update':'/admin/users/store'))?>">
<input type="hidden" name="_csrf" value="<?=htmlspecialchars($csrf)?>"><?php if($edit):?><input type="hidden" name="id" value="<?=(int)($user['id']??0)?>"><?php endif;?>
<label>Anmeldename<input name="username" required minlength="3" maxlength="100" pattern="[A-Za-z0-9._-]+" value="<?=htmlspecialchars((string)($user['username']??''))?>"></label>
<label>Rolle<select name="role"><?php foreach(['admin'=>'Administrator','editor'=>'Editor','viewer'=>'Betrachter'] as $value=>$label):?><option value="<?=$value?>" <?=($user['role']??'viewer')===$value?'selected':''?>><?=$label?></option><?php endforeach;?></select><span class="small">Basis/Standard: 12 Zeichen, Erhöht: 14 Zeichen, Kritisch: 16 Zeichen; Kritisch erlaubt keine vertrauenswürdigen Geräte.</span></label>
<label>Sicherheitsstufe<select name="security_level"><?php foreach($levels as $value=>$label):?><option value="<?=$value?>" <?=($user['security_level']??'standard')===$value?'selected':''?>><?=htmlspecialchars($label)?></option><?php endforeach;?></select></label>
<p class="muted">Die Stufen „Erhöht“ und „Kritisch“ erzwingen automatisch Zwei-Faktor-Authentifizierung. Administratoren dürfen nicht auf „Basis“ gesetzt werden.</p>
<label><input type="checkbox" name="force_2fa" value="1" <?=((int)($user['force_2fa']??0)===1)?'checked':''?>> Zwei-Faktor-Authentifizierung für dieses Konto verpflichtend</label>
<?php if($edit):?><p><strong>Aktueller 2FA-Status:</strong> <?=((int)($user['totp_enabled']??0)===1?'aktiv':'nicht eingerichtet')?></p><?php endif;?>
<label>Passwort <?= $edit?'(leer lassen, um es nicht zu ändern)':'' ?><input type="password" name="password" <?=$edit?'':'required'?> minlength="12" autocomplete="new-password"></label>
<p>Je nach Sicherheitsstufe gelten 12 bis 16 Zeichen. Groß-/Kleinbuchstaben, Ziffer und Sonderzeichen sind erforderlich. Bei administrativer Passwortvergabe muss der Benutzer das Passwort bei der nächsten Anmeldung ändern.</p><?php if($edit):?><p><strong>Letzter Passwortwechsel:</strong> <?=htmlspecialchars((string)($user['password_changed_at']??'–'))?><br><strong>Ablauf:</strong> <?=htmlspecialchars((string)($user['password_expires_at']??'nicht gesetzt'))?></p><?php endif;?>
<label><input type="checkbox" name="active" value="1" <?=((int)($user['active']??1)===1)?'checked':''?>> Konto aktiv</label>
<?php if($edit && (!empty($user['locked_until']) || (int)($user['failed_login_attempts']??0)>0)):?><p><strong>Anmeldestatus:</strong> <?=!empty($user['locked_until'])?'gesperrt bis '.htmlspecialchars((string)$user['locked_until']):(int)$user['failed_login_attempts'].' Fehlversuch(e)'?></p><label><input type="checkbox" name="unlock_account" value="1"> Fehlversuche zurücksetzen und Kontosperre aufheben</label><?php endif;?>
<p><button class="button" type="submit">Speichern</button></p></form>
<?php if($edit):?><section class="card"><h2>Passwortstatus</h2><p><strong>Erzwungener Wechsel:</strong> <?=((int)($user['force_password_change']??0)===1?'ja':'nein')?></p><form method="post" action="<?=htmlspecialchars($base.'/admin/users/force-password-change')?>"><input type="hidden" name="_csrf" value="<?=htmlspecialchars($csrf)?>"><input type="hidden" name="id" value="<?=(int)($user['id']??0)?>"><button class="button" type="submit">Passwortwechsel beim nächsten Login erzwingen</button></form></section><?php endif;?>
<?php if($edit && (int)($user['totp_enabled']??0)===1):?><section class="card"><h2>Zwei-Faktor-Authentifizierung</h2><p>Ein administrativer Reset löscht den TOTP-Schlüssel, alle Backup-Codes und alle vertrauenswürdigen Geräte. Eine bestehende Pflicht bleibt erhalten.</p><form method="post" action="<?=htmlspecialchars($base.'/admin/users/reset-2fa')?>" onsubmit="return confirm('2FA für diesen Benutzer wirklich vollständig zurücksetzen?')"><input type="hidden" name="_csrf" value="<?=htmlspecialchars($csrf)?>"><input type="hidden" name="id" value="<?=(int)($user['id']??0)?>"><button class="button" type="submit">2FA administrativ zurücksetzen</button></form></section><?php endif;?>
<section class="card dataform-context-help-link" aria-label="Kontexthilfe"><h2>Hilfe</h2><p><a href="<?=htmlspecialchars($base.'/admin/help')?>">Kontexthilfe und Bedienungsanleitung öffnen</a></p></section></main></body></html>
