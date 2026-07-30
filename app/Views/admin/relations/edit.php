<?php
$base = defined('BASE_URL') ? BASE_URL : '';

$helpItems = [
    ['file' => 'TUTORIAL_11_RELATIONEN_BEARBEITEN_ERKENNEN_PRUEFEN.md', 'heading' => 'Beziehungen bearbeiten', 'title' => 'Beziehung bearbeiten', 'fallback' => 'Prüfen Sie Tabellen- und Spaltennamen sorgfältig. Änderungen müssen erneut auf DataForms übertragen werden.'],
    ['file' => 'TUTORIAL_10_RELATIONEN_DESIGNER.md', 'heading' => 'Relationen-Designer', 'title' => 'Aktivstatus und Widget', 'fallback' => 'Der Aktivstatus steuert die zentrale Definition; das Widget bestimmt die Darstellung im Formular.'],
];
?><!doctype html><html lang="de"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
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
</head><body><main class="container container-wide"><div class="page-with-help"><div class="page-with-help__content">
<p><a href="<?= $base ?>/admin/relations">← Beziehungen</a></p>
<h1>Beziehung bearbeiten</h1>
<?php if ($error): ?><div class="card error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post" action="<?= $base ?>/admin/relations/update" class="card">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<input type="hidden" name="relation_id" value="<?= (int)$relation['id'] ?>">
<div class="field-grid">
<label>Bezeichnung<input name="name" required maxlength="150" value="<?= htmlspecialchars($relation['name']) ?>"></label>
<label>Haupttabelle<input name="source_table" required value="<?= htmlspecialchars($relation['source_table']) ?>"></label>
<label>Quellfeld<input name="source_field" required value="<?= htmlspecialchars($relation['source_field']) ?>"></label>
<label>Beziehungstyp<select name="relation_type">
<?php foreach (['one_to_one'=>'1:1','one_to_many'=>'1:n','many_to_many'=>'n:m'] as $value=>$label): ?>
<option value="<?= $value ?>" <?= $relation['relation_type']===$value?'selected':'' ?>><?= $label ?></option>
<?php endforeach; ?></select></label>
<label>Zieltabelle<input name="target_table" required value="<?= htmlspecialchars($relation['target_table']) ?>"></label>
<label>Wertspalte<input name="target_value_column" required value="<?= htmlspecialchars($relation['target_value_column']) ?>"></label>
<label>Anzeigespalte<input name="target_label_column" required value="<?= htmlspecialchars($relation['target_label_column']) ?>"></label>
<label>Widget<select name="widget_type">
<?php foreach (['select'=>'Auswahlliste','radio'=>'Radio-Gruppe','many_to_many'=>'Mehrfachauswahl (n:m)'] as $value=>$label): ?>
<option value="<?= $value ?>" <?= $relation['widget_type']===$value?'selected':'' ?>><?= $label ?></option>
<?php endforeach; ?></select></label>
<label>Leere Auswahl<input name="empty_option_label" value="<?= htmlspecialchars((string)$relation['empty_option_label']) ?>"></label>
<label>Zwischentabelle<input name="junction_table" value="<?= htmlspecialchars((string)$relation['junction_table']) ?>"></label>
<label>Lokale Schlüsselspalte<input name="junction_source_column" value="<?= htmlspecialchars((string)$relation['junction_source_column']) ?>"></label>
<label>Zielschlüsselspalte<input name="junction_target_column" value="<?= htmlspecialchars((string)$relation['junction_target_column']) ?>"></label>
<label class="checkbox-line"><input type="checkbox" name="is_active" value="1" <?= (int)$relation['is_active']===1?'checked':'' ?>> Beziehung aktiv</label>
</div>
<button type="submit">Änderungen speichern</button>
</form>
<div class="card"><p>Eine Änderung der zentralen Definition verändert bereits übertragene DataForm-Felder nicht automatisch. Verwenden Sie anschließend in der Übersicht erneut „Übertragen“.</p></div>
</div><?php require __DIR__ . '/../partials/context-help.php'; ?></div></main></body></html>
