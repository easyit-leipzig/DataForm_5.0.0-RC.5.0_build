<?php $base = defined('BASE_URL') ? BASE_URL : ''; ?><!doctype html>
<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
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
<body><main class="container"><div class="page-with-help"><div class="page-with-help__content">
<p><a href="<?= $base ?>/admin">← Administration</a></p><h1>DataForm-Designer</h1>
<p>Formulare werden aus vorhandenen Datenbanktabellen erzeugt und anschließend feldweise konfiguriert.</p>
<?php if ($success): ?><div class="card success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="card error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<p><a class="button" href="<?= $base ?>/admin/forms/create">Neue DataForm anlegen</a></p>
<div class="card"><h2>Vorhandene DataForms</h2>
<?php if (!$forms): ?><p>Noch keine DataForm vorhanden.</p><?php else: ?>
<table><thead><tr><th>Name</th><th>Zieltabelle</th><th>Felder</th><th>Status</th><th>Aktionen</th></tr></thead><tbody>
<?php foreach ($forms as $form): ?><tr>
<td><strong><?= htmlspecialchars($form['name']) ?></strong><?php if (!empty($form['form_title'])): ?><br><small><?= htmlspecialchars($form['form_title']) ?></small><?php endif; ?></td><td><code><?= htmlspecialchars($form['table_name']) ?></code></td>
<td><?= (int)$form['field_count'] ?></td><td><?= $form['is_active'] ? 'aktiv' : 'inaktiv' ?></td>
<td class="table-actions">
<a href="<?= $base ?>/admin/forms/properties?id=<?= (int)$form['id'] ?>">Eigenschaften</a>
<a href="<?= $base ?>/admin/forms/edit?id=<?= (int)$form['id'] ?>">Felder</a>
<?php if ((int)$form['is_active']===1 && (int)($form['allow_create']??1)===1): ?>
<a href="<?= $base ?>/admin/forms/preview?id=<?= (int)$form['id'] ?>">Neu erfassen</a>
<?php endif; ?>
<a href="<?= $base ?>/admin/forms/records?id=<?= (int)$form['id'] ?>">Datensätze</a>
</td>
</tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
</div><?php $helpItems = [
['title'=>'DataForms verwalten','file'=>'TUTORIAL_06_DATAFORM_DESIGNER.md','heading'=>'DataForm-Designer','fallback'=>'Hier werden Formulare aus vorhandenen Tabellen erstellt, konfiguriert und getestet.'],
['title'=>'Eigenschaften und Felder','file'=>'TUTORIAL_12_2_DATAFORM_EIGENSCHAFTEN_CRUD.md','heading'=>'Eigenschaften','fallback'=>'Eigenschaften steuern Titel, Status und CRUD-Rechte; Felder bestimmen Darstellung und Eingabe.'],
['title'=>'Datensätze','file'=>'TUTORIAL_07_DATENSAETZE_VERWALTEN.md','heading'=>'Datensätze verwalten','fallback'=>'Über die Datensatzansicht können Einträge gesucht, bearbeitet und kontrolliert gelöscht werden.']]; require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main></body></html>
