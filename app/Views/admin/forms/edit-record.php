<?php
$base = defined('BASE_URL') ? BASE_URL : '';
function inputValue(array $record, string $name, string $widget): string {
    $value = $record[$name] ?? '';
    if ($value === null) return '';
    if ($widget === 'datetime-local' && $value !== '') {
        return str_replace(' ', 'T', mb_substr((string)$value, 0, 16));
    }
    return (string)$value;
}
?><!doctype html>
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
<p><a href="<?= $base ?>/admin/forms/records?id=<?= (int)$form['id'] ?>">← Datensätze</a></p>
<h1><?= htmlspecialchars($form['name']) ?> – Datensatz bearbeiten</h1>
<p>Datensatz-ID: <code><?= htmlspecialchars((string)$recordId) ?></code></p>
<?php if ($error): ?><div class="card error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<form method="post" action="<?= $base ?>/admin/forms/update-record" class="card generated-form">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<input type="hidden" name="form_id" value="<?= (int)$form['id'] ?>">
<input type="hidden" name="record_id" value="<?= htmlspecialchars((string)$recordId) ?>">

<?php foreach ($fields as $field):
if (!$field['is_visible']) continue;
$name=(string)$field['column_name']; $type=(string)$field['widget_type'];
$value=inputValue($record,$name,$type);
?>
<label><?= htmlspecialchars($field['label']) ?><?= $field['is_required']?' *':'' ?>
<?php if ($type==='textarea'): ?>
<textarea name="<?= htmlspecialchars($name) ?>" rows="5" placeholder="<?= htmlspecialchars((string)$field['placeholder']) ?>"
<?= $field['is_required']?'required':'' ?> <?= $field['is_readonly']?'readonly':'' ?>><?= htmlspecialchars($value) ?></textarea>
<?php elseif ($type==='checkbox'): ?>
<span class="checkbox-line"><input type="checkbox" name="<?= htmlspecialchars($name) ?>" value="1"
<?= ((string)$value==='1')?'checked':'' ?> <?= $field['is_readonly']?'disabled':'' ?>> aktiv</span>
<?php elseif ($type==='select'): ?>
<select name="<?= htmlspecialchars($name) ?>"
data-field-name="<?= htmlspecialchars($name) ?>"
data-selected-value="<?= htmlspecialchars((string)$value) ?>"
<?php if (!empty($field['dependency_parent_field'])): ?>
data-dependent-parent="<?= htmlspecialchars((string)$field['dependency_parent_field']) ?>"
data-options-url="<?= $base ?>/admin/forms/relation-options?field_id=<?= (int)$field['id'] ?>"
<?php endif; ?>
<?= $field['is_required']?'required':'' ?> <?= $field['is_readonly']?'disabled':'' ?>>
<option value=""><?= htmlspecialchars((string)($field['empty_option_label'] ?: 'Bitte auswählen')) ?></option>
<?php foreach (($fieldOptions[(int)$field['id']] ?? []) as $option): ?>
<option value="<?= htmlspecialchars($option['value']) ?>" <?= (string)$value===(string)$option['value']?'selected':'' ?>><?= htmlspecialchars($option['label']) ?></option>
<?php endforeach; ?></select>
<?php elseif ($type==='multiselect'): $selected=json_decode($value,true); if(!is_array($selected))$selected=[]; ?>
<select name="<?= htmlspecialchars($name) ?>[]" multiple size="6" <?= $field['is_required']?'required':'' ?> <?= $field['is_readonly']?'disabled':'' ?>>
<?php foreach (($fieldOptions[(int)$field['id']] ?? []) as $option): ?>
<option value="<?= htmlspecialchars($option['value']) ?>" <?= in_array((string)$option['value'],array_map('strval',$selected),true)?'selected':'' ?>><?= htmlspecialchars($option['label']) ?></option>
<?php endforeach; ?></select>
<?php elseif ($type==='many_to_many'): $selected=$manyToManySelected[(int)$field['id']] ?? []; ?>
<select name="<?= htmlspecialchars($name) ?>[]" multiple size="6" <?= $field['is_required']?'required':'' ?> <?= $field['is_readonly']?'disabled':'' ?>>
<?php foreach (($fieldOptions[(int)$field['id']] ?? []) as $option): ?>
<option value="<?= htmlspecialchars($option['value']) ?>" <?= in_array((string)$option['value'],array_map('strval',$selected),true)?'selected':'' ?>><?= htmlspecialchars($option['label']) ?></option>
<?php endforeach; ?></select>
<?php elseif ($type==='hidden'): ?>
<input type="hidden" name="<?= htmlspecialchars($name) ?>" value="<?= htmlspecialchars($value) ?>">
<?php else: ?>
<input type="<?= htmlspecialchars($type) ?>" name="<?= htmlspecialchars($name) ?>" value="<?= htmlspecialchars($value) ?>"
placeholder="<?= htmlspecialchars((string)$field['placeholder']) ?>"
<?= $field['is_required']?'required':'' ?> <?= $field['is_readonly']?'readonly':'' ?>>
<?php endif; ?>
<?php if ($field['help_text']): ?><small><?= htmlspecialchars($field['help_text']) ?></small><?php endif; ?>
</label>
<?php endforeach; ?>
<button type="submit">Änderungen speichern</button>
</form>
</div><?php $helpItems = [
['title'=>'Datensatz bearbeiten','file'=>'TUTORIAL_07_DATENSAETZE_VERWALTEN.md','heading'=>'Datensatz bearbeiten','fallback'=>'Nur die in der DataForm sichtbaren und bearbeitbaren Felder werden geändert.'],
['title'=>'Pflichtfelder und Schutz','file'=>'TUTORIAL_06_DATAFORM_DESIGNER.md','heading'=>'Pflichtfelder','fallback'=>'Pflichtfelder müssen ausgefüllt werden; schreibgeschützte Felder können nicht verändert werden.'],
['title'=>'Relationen','file'=>'TUTORIAL_11_RELATIONEN_BEARBEITEN_ERKENNEN_PRUEFEN.md','heading'=>'Relationen prüfen','fallback'=>'Auswahlwerte werden aus den zugeordneten Relationstabellen gelesen.']]; require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main>
<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('select[data-dependent-parent]').forEach((child) => {
    const parent = document.querySelector(`[name="${CSS.escape(child.dataset.dependentParent)}"]`);
    if (!parent) return;
    const selected = child.dataset.selectedValue || '';
    const emptyText = child.options[0]?.textContent || 'Bitte auswählen';

    const reload = async () => {
      child.innerHTML = '';
      child.add(new Option(emptyText, ''));
      child.disabled = true;
      if (!parent.value) return;
      try {
        const url = new URL(child.dataset.optionsUrl, window.location.href);
        url.searchParams.set('parent_value', parent.value);
        const response = await fetch(url, {headers:{'Accept':'application/json'}});
        const data = await response.json();
        if (!response.ok || !data.ok) throw new Error(data.error || 'Optionen konnten nicht geladen werden.');
        data.options.forEach((item) => {
          const option = new Option(item.label, item.value);
          if (String(item.value) === String(selected)) option.selected = true;
          child.add(option);
        });
        child.disabled = false;
      } catch (error) {
        child.add(new Option('Fehler beim Laden', ''));
        console.error(error);
      }
    };
    parent.addEventListener('change', () => {
      child.dataset.selectedValue = '';
      reload();
    });
    reload();
  });
});
</script>
</body></html>
