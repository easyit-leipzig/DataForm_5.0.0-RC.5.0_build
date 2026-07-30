<?php
$base = defined('BASE_URL') ? BASE_URL : '';
$typeLabels = [
 'one_to_one' => '1:1',
 'one_to_many' => '1:n',
 'many_to_many' => 'n:m',
];

$helpItems = [
    ['file' => 'TUTORIAL_10_RELATIONEN_DESIGNER.md', 'heading' => 'Relationen-Designer', 'title' => 'Zentrale Beziehungen', 'fallback' => 'Definieren Sie Beziehungen zentral und übertragen Sie sie anschließend auf passende DataForms.'],
    ['file' => 'TUTORIAL_11_RELATIONEN_BEARBEITEN_ERKENNEN_PRUEFEN.md', 'heading' => 'Beziehungen bearbeiten', 'title' => 'Bearbeiten und prüfen', 'fallback' => 'Nutzen Sie Bearbeitung, automatische Erkennung, Konsistenzprüfung und Diagramm zur Kontrolle.'],
    ['file' => 'TUTORIAL_09_ECHTE_N_M_BEZIEHUNGEN.md', 'heading' => 'n:m-Beziehungen', 'title' => 'n:m-Beziehungen', 'fallback' => 'Für Mehrfachzuordnungen ist eine korrekt konfigurierte Zwischentabelle erforderlich.'],
];
?><!doctype html><html lang="de"><head>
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
<body><main class="container container-wide"><div class="page-with-help"><div class="page-with-help__content">
<p><a href="<?= $base ?>/admin">← Administration</a></p>
<h1>Beziehungen verwalten</h1>
<p>Hier werden Beziehungen zentral definiert. Danach können sie auf eine passende DataForm übertragen werden.</p>
<?php if ($success): ?><div class="card success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="card error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<p class="action-row">
<a class="button" href="<?= $base ?>/admin/relations/create">Neue Beziehung anlegen</a>
<a class="button secondary" href="<?= $base ?>/admin/relations/detect">Automatisch erkennen</a>
<a class="button secondary" href="<?= $base ?>/admin/relations/audit">Konsistenz prüfen</a>
<a class="button secondary" href="<?= $base ?>/admin/relations/diagram">Diagramm anzeigen</a>
</p>

<div class="card"><h2>Vorhandene Beziehungen</h2>
<?php if (!$relations): ?><p>Noch keine zentrale Beziehung vorhanden.</p><?php else: ?>
<div class="table-scroll"><table><thead><tr>
<th>ID</th><th>Bezeichnung</th><th>Haupttabelle/Feld</th><th>Typ</th>
<th>Zieltabelle</th><th>Zwischentabelle</th><th>Status</th><th>DataForm-Zuordnung</th><th>Aktionen</th>
</tr></thead><tbody>
<?php foreach ($relations as $relation): ?>
<tr>
<td><?= (int)$relation['id'] ?></td>
<td><?= htmlspecialchars($relation['name']) ?></td>
<td><code><?= htmlspecialchars($relation['source_table']) ?>.<?= htmlspecialchars($relation['source_field']) ?></code></td>
<td><?= htmlspecialchars($typeLabels[$relation['relation_type']] ?? $relation['relation_type']) ?></td>
<td><code><?= htmlspecialchars($relation['target_table']) ?></code><br>
<small><?= htmlspecialchars($relation['target_value_column']) ?> → <?= htmlspecialchars($relation['target_label_column']) ?></small></td>
<td><?= $relation['junction_table'] ? '<code>'.htmlspecialchars($relation['junction_table']).'</code>' : '–' ?></td>
<td><?= (int)$relation['is_active'] === 1 ? 'aktiv' : 'inaktiv' ?></td>
<td>
<form method="post" action="<?= $base ?>/admin/relations/apply" class="compact-form">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<input type="hidden" name="relation_id" value="<?= (int)$relation['id'] ?>">
<select name="form_id" required><option value="">DataForm auswählen</option>
<?php foreach ($forms as $form): if ($form['table_name'] !== $relation['source_table']) continue; ?>
<option value="<?= (int)$form['id'] ?>"><?= htmlspecialchars($form['name']) ?></option>
<?php endforeach; ?></select>
<button type="submit">Übertragen</button></form>
</td>
<td><p><a href="<?= $base ?>/admin/relations/edit?id=<?= (int)$relation['id'] ?>">Bearbeiten</a></p>
<details><summary>Löschen</summary>
<form method="post" action="<?= $base ?>/admin/relations/destroy" class="delete-record-form">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<input type="hidden" name="relation_id" value="<?= (int)$relation['id'] ?>">
<label>ID <?= (int)$relation['id'] ?> bestätigen
<input name="confirmation" required></label>
<button class="danger" type="submit">Definition löschen</button>
</form></details></td>
</tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?></div>
</div><?php require __DIR__ . '/../partials/context-help.php'; ?></div></main></body></html>
