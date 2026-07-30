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
<h1>Grafische Beziehungsübersicht</h1>
<p>Die Darstellung zeigt alle aktiven zentralen Beziehungen. Sie verändert weder Tabellen noch DataForms.</p>
<div class="card diagram-scroll">
<?php if (!$diagram['nodes']): ?><p>Es sind noch keine aktiven Beziehungen vorhanden.</p><?php else: ?>
<svg class="relation-diagram" width="<?= (int)$diagram['width'] ?>" height="<?= (int)$diagram['height'] ?>" viewBox="0 0 <?= (int)$diagram['width'] ?> <?= (int)$diagram['height'] ?>" role="img" aria-label="Tabellenbeziehungen">
<defs><marker id="arrow" markerWidth="10" markerHeight="10" refX="9" refY="3" orient="auto"><path d="M0,0 L0,6 L9,3 z"></path></marker></defs>
<?php foreach ($diagram['edges'] as $edge): ?>
<line x1="<?= $edge['source_x'] ?>" y1="<?= $edge['source_y'] ?>" x2="<?= $edge['target_x'] ?>" y2="<?= $edge['target_y'] ?>" class="diagram-edge" marker-end="url(#arrow)"></line>
<text x="<?= ($edge['source_x']+$edge['target_x'])/2 ?>" y="<?= ($edge['source_y']+$edge['target_y'])/2-8 ?>" class="diagram-label"><?= htmlspecialchars($edge['label'].' · '.$edge['name']) ?></text>
<?php endforeach; ?>
<?php foreach ($diagram['nodes'] as $node): ?>
<g class="diagram-node">
<rect x="<?= $node['x'] ?>" y="<?= $node['y'] ?>" width="<?= $node['width'] ?>" height="<?= $node['height'] ?>" rx="8"></rect>
<text x="<?= $node['x']+16 ?>" y="<?= $node['y']+32 ?>" class="diagram-table"><?= htmlspecialchars($node['name']) ?></text>
<text x="<?= $node['x']+16 ?>" y="<?= $node['y']+58 ?>" class="diagram-subtitle">Datenbanktabelle</text>
</g>
<?php endforeach; ?>
</svg>
<?php endif; ?></div>
</div><?php require __DIR__ . '/../partials/context-help.php'; ?></div></main></body></html>
