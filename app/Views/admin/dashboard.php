<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars((defined('BASE_URL') ? BASE_URL : '') . '/assets/css/app.css?v=17', ENT_QUOTES, 'UTF-8') ?>">

<style id="easydidak-help-frame-critical">
@media (min-width: 901px) {
  .page-with-help { display:block !important; }
  .page-with-help__content { min-width:0; margin-right:390px !important; }
  .context-help {
    display:block !important; position:fixed !important; z-index:1000 !important;
    top:18px !important; right:18px !important; width:350px !important;
    max-height:calc(100vh - 36px) !important; overflow-y:auto !important;
    box-sizing:border-box !important; background:#f7f9fb !important;
    border:2px solid #1f5c99 !important; border-radius:10px !important;
    padding:18px !important; box-shadow:0 8px 28px rgba(31,43,55,.22) !important;
  }
}
@media (max-width: 900px) {
  .page-with-help { display:block !important; }
  .page-with-help__content { margin-right:0 !important; }
  .context-help { display:block !important; position:static !important; width:auto !important;
    max-height:none !important; overflow:visible !important; margin-top:24px !important;
    background:#f7f9fb !important; border:2px solid #1f5c99 !important;
    border-radius:10px !important; padding:18px !important; }
}
.context-help__title { background:#e9eef4; border-bottom:1px solid #cfd6df; margin:-18px -18px 14px; padding:16px 18px 12px; }
.context-help__title h2 { margin:0; }
.context-help__item + .context-help__item { border-top:1px solid #d9dee5; margin-top:16px; padding-top:16px; }
</style>
</head>
<body>
<div style="position:fixed;left:18px;bottom:18px;z-index:1100;background:#fff;border:1px solid #cfd6df;border-radius:8px;padding:10px 12px;box-shadow:0 4px 18px rgba(0,0,0,.12)">
<?php $authUser = \EasyDidak\Core\Auth::user(); ?>
<strong><?= htmlspecialchars((string)($authUser['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
<span>(<?= htmlspecialchars((string)($authUser['role'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)</span>
<form method="post" action="<?= htmlspecialchars((defined('BASE_URL') ? BASE_URL : '') . '/logout', ENT_QUOTES, 'UTF-8') ?>" style="display:inline;margin-left:8px">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars(\EasyDidak\Core\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<button type="submit" class="button" style="padding:5px 9px">Abmelden</button></form></div>
<main class="container container-wide">
    <div class="page-with-help">
        <div class="page-with-help__content">
            <header class="page-header">
                <h1>Basis-Adminoberfläche</h1><?php $expiryWarning=(string)\EasyDidak\Core\Session::get('password_expiry_warning',''); if($expiryWarning!==''):?><div class="card"><strong>Passworthinweis:</strong> Ihr Passwort läuft am <?=htmlspecialchars($expiryWarning)?> ab. <a href="<?=htmlspecialchars((defined('BASE_URL')?BASE_URL:'').'/account/password')?>">Jetzt ändern</a>.</div><?php endif;?>
                <p class="page-intro">Die Funktionen bleiben in voller Breite. Die zugehörige Dokumentationshilfe steht im mitscrollenden Rahmen rechts.</p>
            </header>

            <div class="admin-function-list">
                <?php foreach ($adminItems as $item): ?>
                    <section class="card admin-function-card">
                        <h2><?= htmlspecialchars((string) $item['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p><?= htmlspecialchars((string) $item['description'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php if ($item['value'] !== null): ?>
                            <p class="status-line"><strong>Status:</strong>
                                <span class="status-badge <?= $item['value'] === 'verbunden' ? 'status-badge--success' : 'status-badge--error' ?>">
                                    <?= htmlspecialchars((string) $item['value'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </p>
                        <?php endif; ?>
                        <?php if ($item['url'] !== null && $item['button'] !== null): ?>
                            <a class="button" href="<?= htmlspecialchars((string) $item['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $item['button'], ENT_QUOTES, 'UTF-8') ?></a>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
            </div>

            <nav class="footer-nav" aria-label="Weitere Bereiche">
                <a href="<?= htmlspecialchars((defined('BASE_URL') ? BASE_URL : '') . '/', ENT_QUOTES, 'UTF-8') ?>">Startseite</a>
                <span aria-hidden="true">·</span>
                <span>Installer nach Installation gesperrt</span>
            </nav>
        </div>

        <?php
        $helpItems = array_map(static fn(array $item): array => [
            'title' => (string)$item['help']['title'],
            'text' => (string)$item['help']['text'],
            'source' => (string)$item['help']['source'],
        ], $adminItems);
        require __DIR__ . '/partials/context-help.php';
        ?>
    </div>
<section class="card"><h2>RC-Freigabe</h2><p><a href="<?= htmlspecialchars($baseUrl . '/admin/acceptance-wizard') ?>">Geführte Zielumgebungsabnahme öffnen</a></p></section>
</main>
</body>
</html>
