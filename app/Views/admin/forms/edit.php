<?php $base = defined('BASE_URL') ? BASE_URL : ''; $widgets=['text'=>'Text','textarea'=>'Textbereich','number'=>'Ganzzahl','decimal'=>'Dezimalzahl','date'=>'Datum','datetime-local'=>'Datum und Zeit','checkbox'=>'Checkbox','email'=>'E-Mail','url'=>'URL','hidden'=>'Versteckt','select'=>'Auswahlliste (Relation)','multiselect'=>'Mehrfachauswahl (JSON)','many_to_many'=>'Mehrfachauswahl (n:m)']; ?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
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
<h1><?= htmlspecialchars($form['name']) ?> konfigurieren</h1><p>Zieltabelle: <code><?= htmlspecialchars($form['table_name']) ?></code></p>
<?php if ($success): ?><div class="card success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="card error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post" action="<?= $base ?>/admin/forms/update">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>"><input type="hidden" name="form_id" value="<?= (int)$form['id'] ?>">
<?php foreach ($fields as $field): $id=(int)$field['id']; ?>
<div class="card form-field-config"><h2><code><?= htmlspecialchars($field['column_name']) ?></code></h2><p class="field-admin-help"><strong>Hilfe:</strong> Dieses Element steuert das Tabellenfeld <code><?= htmlspecialchars($field['column_name']) ?></code>. Widget, Beschriftung, Sichtbarkeit, Pflichtstatus und gegebenenfalls Relation werden hier gemeinsam festgelegt.</p>
<div class="field-grid">
<label>Bezeichnung<input name="fields[<?= $id ?>][label]" value="<?= htmlspecialchars($field['label']) ?>"></label>
<label>Widget<select name="fields[<?= $id ?>][widget_type]"><?php foreach ($widgets as $value=>$label): ?>
<option value="<?= $value ?>" <?= $field['widget_type']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
<label>Platzhalter<input name="fields[<?= $id ?>][placeholder]" value="<?= htmlspecialchars((string)$field['placeholder']) ?>"></label>
<label>Hilfetext<input name="fields[<?= $id ?>][help_text]" value="<?= htmlspecialchars((string)$field['help_text']) ?>"></label>
<label>Reihenfolge<input type="number" name="fields[<?= $id ?>][sort_order]" value="<?= (int)$field['sort_order'] ?>"></label>
<label>Relationstabelle<select name="fields[<?= $id ?>][relation_table]"><option value="">Keine</option>
<?php foreach ($relationTables as $relationTable): $rt=(string)$relationTable['name']; ?>
<option value="<?= htmlspecialchars($rt) ?>" <?= (string)$field['relation_table']===$rt?'selected':'' ?>><?= htmlspecialchars($rt) ?></option>
<?php endforeach; ?></select></label>
<label>Wertspalte<input name="fields[<?= $id ?>][relation_value_column]" value="<?= htmlspecialchars((string)$field['relation_value_column']) ?>" placeholder="id"></label>
<label>Anzeigespalte<input name="fields[<?= $id ?>][relation_label_column]" value="<?= htmlspecialchars((string)$field['relation_label_column']) ?>" placeholder="name"></label>
<label>Leere Auswahl<input name="fields[<?= $id ?>][empty_option_label]" value="<?= htmlspecialchars((string)$field['empty_option_label']) ?>" placeholder="Bitte auswählen"></label>
<label>Zwischentabelle<input name="fields[<?= $id ?>][junction_table]" value="<?= htmlspecialchars((string)$field['junction_table']) ?>" placeholder="course_subject"></label>
<label>Lokale Schlüsselspalte<input name="fields[<?= $id ?>][junction_local_column]" value="<?= htmlspecialchars((string)$field['junction_local_column']) ?>" placeholder="course_id"></label>
<label>Zielschlüsselspalte<input name="fields[<?= $id ?>][junction_target_column]" value="<?= htmlspecialchars((string)$field['junction_target_column']) ?>" placeholder="subject_id"></label>
<label>Abhängig von Formularfeld<input name="fields[<?= $id ?>][dependency_parent_field]" value="<?= htmlspecialchars((string)$field['dependency_parent_field']) ?>" placeholder="country_id"></label>
<label>Filterspalte der Zieltabelle<input name="fields[<?= $id ?>][dependency_filter_column]" value="<?= htmlspecialchars((string)$field['dependency_filter_column']) ?>" placeholder="country_id"></label>
</div>
<p><small>Für ein abhängiges Select werden der Feldname des übergeordneten Selects und die dazu passende Filterspalte der Zieltabelle eingetragen.</small></p>
<div class="inline-checks">
<label><input type="checkbox" name="fields[<?= $id ?>][is_visible]" <?= $field['is_visible']?'checked':'' ?>> sichtbar</label>
<label><input type="checkbox" name="fields[<?= $id ?>][is_required]" <?= $field['is_required']?'checked':'' ?>> Pflichtfeld</label>
<label><input type="checkbox" name="fields[<?= $id ?>][is_readonly]" <?= $field['is_readonly']?'checked':'' ?>> schreibgeschützt</label>
</div></div><?php endforeach; ?>
<button type="submit">Konfiguration speichern</button>
<a class="button" href="<?= $base ?>/admin/forms/preview?id=<?= (int)$form['id'] ?>">Vorschau öffnen</a>
</form></div><?php $helpItems = [
['title'=>'Feldkonfiguration','file'=>'TUTORIAL_06_DATAFORM_DESIGNER.md','heading'=>'Felder konfigurieren','fallback'=>'Bezeichnung, Widget, Reihenfolge, Sichtbarkeit und Pflichtstatus werden je Tabellenfeld festgelegt.'],
['title'=>'Relationen','file'=>'TUTORIAL_08_RELATIONEN_UND_AUSWAHLFELDER.md','heading'=>'Auswahlfelder','fallback'=>'Relationstabelle, Wert- und Anzeigespalte erzeugen dynamische Auswahllisten.'],
['title'=>'Abhängige Auswahl','file'=>'TUTORIAL_12_DIAGRAMM_UND_ABHAENGIGE_AUSWAHLFELDER.md','heading'=>'Abhängige Auswahlfelder','fallback'=>'Übergeordnetes Formularfeld und Filterspalte begrenzen die Auswahl eines untergeordneten Feldes.'],
['title'=>'n:m-Felder','file'=>'TUTORIAL_09_ECHTE_N_M_BEZIEHUNGEN.md','heading'=>'n:m-Beziehungen','fallback'=>'Zwischentabelle sowie lokale und Zielschlüsselspalte bilden Mehrfachzuordnungen ab.']]; require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main></body></html>
