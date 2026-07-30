<?php
$base = defined('BASE_URL') ? BASE_URL : '';
$labels = [];
$relationMaps = [];
foreach ($fields as $field) {
    $columnName = (string)$field['column_name'];
    $labels[$columnName] = (string)$field['label'];
    if (in_array((string)$field['widget_type'], ['select','multiselect'], true)) {
        foreach (($fieldOptions[(int)$field['id']] ?? []) as $option) {
            $relationMaps[$columnName][(string)$option['value']] = (string)$option['label'];
        }
        $relationMaps[$columnName]['__widget'] = (string)$field['widget_type'];
    }
}
$queryBase = $base . '/admin/forms/records?id=' . (int)$form['id'] . '&q=' . urlencode($search);
?><!doctype html>
<html lang="de">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title) ?></title>
<link rel="stylesheet" href="<?= $base ?>/assets/css/app.css?v=17">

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
<p><a href="<?= $base ?>/admin/forms">← DataForms</a> ·
<a href="<?= $base ?>/admin/forms/preview?id=<?= (int)$form['id'] ?>">Neuen Datensatz erfassen</a></p>
<h1><?= htmlspecialchars($form['name']) ?> – Datensätze</h1>
<p>Zieltabelle: <code><?= htmlspecialchars($form['table_name']) ?></code>,
Primärschlüssel: <code><?= htmlspecialchars($primaryKey) ?></code></p>

<?php if ($success): ?><div class="card success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="card error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<form method="get" action="<?= $base ?>/admin/forms/records" class="card record-search">
<input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
<label>Datensätze durchsuchen
<input type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Suchbegriff"></label>
<button type="submit">Suchen</button>
<?php if ($search !== ''): ?><a class="button secondary" href="<?= $base ?>/admin/forms/records?id=<?= (int)$form['id'] ?>">Zurücksetzen</a><?php endif; ?>
</form>

<div class="card">
<p><strong><?= (int)$result['total'] ?></strong> Datensätze gefunden.</p>
<?php if (!$result['records']): ?>
<p>Keine Datensätze vorhanden.</p>
<?php else: ?>
<div class="table-scroll"><table><thead><tr>
<?php foreach (array_keys($result['records'][0]) as $column): ?>
<th><?= htmlspecialchars($labels[$column] ?? $column) ?></th>
<?php endforeach; ?><th>Aktionen</th>
</tr></thead><tbody>
<?php foreach ($result['records'] as $record): $recordId=(string)$record[$primaryKey]; ?>
<tr>
<?php foreach ($record as $column => $value):
$display = $value === null ? 'NULL' : (string)$value;
if (isset($relationMaps[$column])) {
    if (($relationMaps[$column]['__widget'] ?? '') === 'multiselect') {
        $decoded = json_decode((string)$value, true);
        $parts = [];
        if (is_array($decoded)) foreach ($decoded as $item) $parts[] = $relationMaps[$column][(string)$item] ?? ('#'.(string)$item);
        $display = implode(', ', $parts);
    } else {
        $display = $relationMaps[$column][(string)$value] ?? ($value === null ? 'NULL' : '#'.(string)$value);
    }
}
?>
<td><?= htmlspecialchars(mb_strimwidth($display, 0, 100, '…')) ?></td>
<?php endforeach; ?>
<td class="actions">
<a href="<?= $base ?>/admin/forms/edit-record?id=<?= (int)$form['id'] ?>&record=<?= urlencode($recordId) ?>">Bearbeiten</a>
<details><summary>Löschen</summary>
<form method="post" action="<?= $base ?>/admin/forms/delete-record" class="delete-record-form">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<input type="hidden" name="form_id" value="<?= (int)$form['id'] ?>">
<input type="hidden" name="record_id" value="<?= htmlspecialchars($recordId) ?>">
<label>ID <code><?= htmlspecialchars($recordId) ?></code> bestätigen
<input name="confirmation" required autocomplete="off"></label>
<button type="submit" class="danger">Endgültig löschen</button>
</form></details>
</td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?>
</div>

<?php if ($result['pages'] > 1): ?>
<nav class="pagination" aria-label="Seitennavigation">
<?php if ($result['page'] > 1): ?><a href="<?= $queryBase ?>&page=<?= $result['page']-1 ?>">← Zurück</a><?php endif; ?>
<span>Seite <?= (int)$result['page'] ?> von <?= (int)$result['pages'] ?></span>
<?php if ($result['page'] < $result['pages']): ?><a href="<?= $queryBase ?>&page=<?= $result['page']+1 ?>">Weiter →</a><?php endif; ?>
</nav>
<?php endif; ?>
</div><?php $helpItems = [
['title'=>'Suchen und Blättern','file'=>'TUTORIAL_07_DATENSAETZE_VERWALTEN.md','heading'=>'Datensätze suchen','fallback'=>'Die Suche filtert die sichtbaren Datensätze; die Seitennavigation begrenzt große Ergebnismengen.'],
['title'=>'Bearbeiten','file'=>'TUTORIAL_07_DATENSAETZE_VERWALTEN.md','heading'=>'Datensatz bearbeiten','fallback'=>'Bearbeiten öffnet den gewählten Datensatz in der konfigurierten DataForm.'],
['title'=>'Kontrolliert löschen','file'=>'TUTORIAL_07_DATENSAETZE_VERWALTEN.md','heading'=>'Datensatz löschen','fallback'=>'Vor dem endgültigen Löschen muss der Primärschlüssel des Datensatzes bestätigt werden.']]; require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main></body></html>
