<?php
use EasyDidak\Core\Session;
$base = defined('BASE_URL') ? BASE_URL : '';
$flashError = (string)Session::get('flash_error', '');
Session::remove('flash_error');
$total = array_sum($usage);
?><!doctype html>
<html lang="de"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title) ?></title>
<link rel="stylesheet" href="<?= htmlspecialchars($base . '/assets/css/app.css?v=17') ?>">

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
</head><body><main class="container container-wide"><div class="page-with-help"><div class="page-with-help__content">
<p><a href="<?= htmlspecialchars($base . '/admin/tables') ?>">← Tabellenverwaltung</a></p>
<h1>Tabelle löschen</h1>

<?php if ($error || $flashError): ?>
<div class="card error"><?= htmlspecialchars($error ?: $flashError) ?></div>
<?php endif; ?>

<div class="card danger-zone">
<h2><code><?= htmlspecialchars($table) ?></code></h2>
<p><strong>Diese Aktion löscht die Tabelle und alle darin enthaltenen Datensätze dauerhaft.</strong></p>
<p>Gefundene DataForm- und Relationsverweise: <strong><?= (int)$total ?></strong></p>

<form method="post" action="<?= htmlspecialchars($base . '/admin/tables/destroy-table') ?>">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<input type="hidden" name="table" value="<?= htmlspecialchars($table) ?>">

<?php if ($total > 0): ?>
<label class="checkbox-line">
<input type="checkbox" name="remove_metadata" value="1" required>
Zugehörige DataForms und Relationsmetadaten ebenfalls kontrolliert entfernen
</label>
<?php endif; ?>

<label>Zur Bestätigung den Tabellennamen eingeben
<input name="confirmation" required autocomplete="off" placeholder="<?= htmlspecialchars($table) ?>">
</label>
<button type="submit" class="danger">Tabelle dauerhaft löschen</button>
</form>
</div>
</div><?php $helpItems = [['title'=>'Tabelle löschen','file'=>'TUTORIAL_12_1_TABELLEN_CRUD_UMBENENNEN_MIT_DATAFORM_ERHALT.md','heading'=>'Tabelle löschen','fallback'=>'Löscht Tabelle und Datensätze dauerhaft.'],['title'=>'Metadaten entfernen','file'=>'TUTORIAL_12_1_TABELLEN_CRUD_UMBENENNEN_MIT_DATAFORM_ERHALT.md','heading'=>'Metadaten','fallback'=>'Verknüpfte DataForms und Relationsmetadaten müssen kontrolliert mit entfernt werden.']]; require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main></body></html>
