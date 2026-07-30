<?php
$base = defined('BASE_URL') ? BASE_URL : '';
$error = $error ?: (string)\EasyDidak\Core\Session::get('flash_error', '');
\EasyDidak\Core\Session::remove('flash_error');
?><!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title) ?></title><link rel="stylesheet" href="<?= $base ?>/assets/css/app.css?v=17">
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
<body><main class="container"><div class="page-with-help"><div class="page-with-help__content"><p><a href="<?= $base ?>/admin/forms">← DataForms</a></p>
<h1>Neue DataForm anlegen</h1>
<?php if ($error): ?><div class="card error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post" action="<?= $base ?>/admin/forms/store" class="card">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<label>Formularname<input name="name" required maxlength="150" placeholder="Fächer verwalten"></label>
<label>Zieltabelle<select name="table_name" required><option value="">Bitte auswählen</option>
<?php foreach ($tables as $table): ?><option value="<?= htmlspecialchars($table['name']) ?>"><?= htmlspecialchars($table['name']) ?></option><?php endforeach; ?>
</select></label>
<label>Beschreibung<textarea name="description" rows="4"></textarea></label>
<button type="submit">DataForm erzeugen</button></form>
</div><?php $helpItems = [
['title'=>'Formularname','file'=>'TUTORIAL_06_DATAFORM_DESIGNER.md','heading'=>'Neue DataForm','fallback'=>'Der interne Name identifiziert die DataForm eindeutig.'],
['title'=>'Zieltabelle','file'=>'TUTORIAL_06_DATAFORM_DESIGNER.md','heading'=>'Zieltabelle','fallback'=>'Die ausgewählte Tabelle liefert automatisch die Ausgangsfelder des Formulars.'],
['title'=>'Beschreibung','file'=>'TUTORIAL_12_2_DATAFORM_EIGENSCHAFTEN_CRUD.md','heading'=>'Beschreibung','fallback'=>'Die Beschreibung erläutert Zweck und Verwendung des Formulars.']]; require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main></body></html>
