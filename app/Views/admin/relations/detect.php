<?php $base=defined('BASE_URL')?BASE_URL:''; ?>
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
<body><main class="container container-wide"><div class="page-with-help"><div class="page-with-help__content">
<p><a href="<?= $base ?>/admin/relations">← Beziehungen</a></p>
<h1>Beziehungen automatisch erkennen</h1>
<p>Die Vorschläge beruhen auf Feldnamen wie <code>teacher_id</code> und auf Tabellen mit zwei Primärschlüsselspalten. Es wird erst nach Ihrer Bestätigung eine Definition gespeichert.</p>
<?php if ($success): ?><div class="card success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="card error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<div class="card">
<?php if (!$candidates): ?><p>Keine neuen plausiblen Beziehungsvorschläge gefunden.</p><?php else: ?>
<div class="table-scroll"><table><thead><tr><th>Vorschlag</th><th>Typ</th><th>Ziel</th><th>Grund</th><th>Aktion</th></tr></thead><tbody>
<?php foreach ($candidates as $candidate): ?>
<tr>
<td><strong><?= htmlspecialchars($candidate['name']) ?></strong><br><code><?= htmlspecialchars($candidate['source_table']) ?>.<?= htmlspecialchars($candidate['source_field']) ?></code></td>
<td><?= $candidate['relation_type']==='many_to_many'?'n:m':'1:n' ?><br><small>Vertrauen: <?= htmlspecialchars($candidate['confidence']) ?></small></td>
<td><code><?= htmlspecialchars($candidate['target_table']) ?></code><br>
<?php if ($candidate['junction_table']): ?><small>über <?= htmlspecialchars($candidate['junction_table']) ?></small><?php endif; ?></td>
<td><?= htmlspecialchars($candidate['reason']) ?></td>
<td><form method="post" action="<?= $base ?>/admin/relations/import-candidate">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<input type="hidden" name="candidate_key" value="<?= htmlspecialchars($candidate['candidate_key']) ?>">
<button type="submit">Übernehmen</button></form></td>
</tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?></div>
</div><?php require __DIR__ . '/../partials/context-help.php'; ?></div></main></body></html>
