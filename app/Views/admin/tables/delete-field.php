<?php
use EasyDidak\Core\Session;
$base = defined('BASE_URL') ? BASE_URL : '';
$flashError = (string)Session::get('flash_error', '');
Session::remove('flash_error');
?><!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars($base . '/assets/css/app.css?v=17', ENT_QUOTES, 'UTF-8') ?>">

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
<main class="container container-wide"><div class="page-with-help"><div class="page-with-help__content">
    <p><a href="<?= htmlspecialchars($base . '/admin/tables/show?table=' . rawurlencode($table), ENT_QUOTES, 'UTF-8') ?>">← Tabellenstruktur</a></p>
    <h1>Feld dauerhaft löschen</h1>

    <?php if ($error !== ''): ?>
        <div class="card error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php elseif ($flashError !== ''): ?>
        <div class="card error"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($error === ''): ?>
        <div class="card danger-card">
            <h2>Achtung: Datenverlust</h2>
            <p>Das Feld <code><?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?></code> aus der Tabelle
                <code><?= htmlspecialchars($table, ENT_QUOTES, 'UTF-8') ?></code> wird einschließlich aller darin gespeicherten Werte endgültig gelöscht.</p>
            <dl>
                <dt>Datentyp</dt><dd><?= htmlspecialchars((string)($column['COLUMN_TYPE'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>NULL erlaubt</dt><dd><?= htmlspecialchars((string)($column['IS_NULLABLE'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Standardwert</dt><dd><?= htmlspecialchars((string)($column['COLUMN_DEFAULT'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>
            </dl>
        </div>

        <form method="post" action="<?= htmlspecialchars($base . '/admin/tables/destroy-field', ENT_QUOTES, 'UTF-8') ?>" class="card">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="table" value="<?= htmlspecialchars($table, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="field" value="<?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?>">

            <label>
                Zur Bestätigung den Feldnamen <code><?= htmlspecialchars($field, ENT_QUOTES, 'UTF-8') ?></code> eingeben
                <input type="text" name="confirmation" required autocomplete="off">
            </label>

            <button type="submit" class="danger-button">Feld endgültig löschen</button>
            <a class="button secondary-button" href="<?= htmlspecialchars($base . '/admin/tables/show?table=' . rawurlencode($table), ENT_QUOTES, 'UTF-8') ?>">Abbrechen</a>
        </form>
    <?php endif; ?>
</div><?php $helpItems = [['title'=>'Feld löschen','file'=>'TUTORIAL_05_FELDER_SICHER_LOESCHEN.md','heading'=>'Ziel','fallback'=>'Löscht ein nicht geschütztes Feld einschließlich aller gespeicherten Werte.'],['title'=>'Bestätigung','file'=>'TUTORIAL_05_FELDER_SICHER_LOESCHEN.md','heading'=>'Sicherheitsmechanismen','fallback'=>'Der Feldname muss zur Bestätigung exakt eingegeben werden.']]; require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main>
</body>
</html>
