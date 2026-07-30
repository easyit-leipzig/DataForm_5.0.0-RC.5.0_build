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
<h1>Relationsprüfung</h1>
<p>Die Prüfung vergleicht jede zentrale Definition mit dem aktuellen Datenbankschema und den DataForm-Feldern.</p>
<div class="card">
<?php if (!$results): ?><p>Keine Beziehungen vorhanden.</p><?php else: ?>
<div class="table-scroll"><table><thead><tr><th>Beziehung</th><th>Status</th><th>Prüfergebnis</th><th>DataForms</th></tr></thead><tbody>
<?php foreach ($results as $result): $r=$result['relation']; ?>
<tr>
<td><a href="<?= $base ?>/admin/relations/edit?id=<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['name']) ?></a><br>
<code><?= htmlspecialchars($r['source_table']) ?>.<?= htmlspecialchars($r['source_field']) ?></code></td>
<td><span class="status status-<?= htmlspecialchars($result['status']) ?>"><?= htmlspecialchars($result['status']) ?></span></td>
<td><?php if (!$result['issues']): ?>Keine Schemafehler gefunden.
<?php else: ?><ul><?php foreach ($result['issues'] as $issue): ?><li><?= htmlspecialchars($issue) ?></li><?php endforeach; ?></ul><?php endif; ?></td>
<td><?= (int)$result['applied_forms'] ?> passende Feldkonfiguration(en)</td>
</tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?></div>
</div><?php require __DIR__ . '/../partials/context-help.php'; ?></div></main></body></html>
