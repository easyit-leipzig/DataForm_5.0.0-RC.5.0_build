<?php
$base = defined('BASE_URL') ? BASE_URL : '';
$statusLabels = ['current' => 'aktuell', 'review' => 'prüfen', 'outdated' => 'veraltet', 'missing' => 'Quelle fehlt'];
$helpItems = [
    ['title' => 'Dokumentdetails', 'file' => 'PHASE_12_VERSIONIERTE_DOKUMENTATIONSHILFE.md', 'heading' => 'Metadaten', 'fallback' => 'Die Detailansicht zeigt Quelldatei, Version, Prüfsumme, Änderungsdatum und die enthaltenen Überschriften.'],
    ['title' => 'Quelltextansicht', 'file' => 'PHASE_11_HILFE_DRUCK_UND_EXPORT.md', 'heading' => 'Export', 'fallback' => 'Der Markdown-Quelltext wird unverändert und nur lesend angezeigt.'],
];
?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title><link rel="stylesheet" href="<?= htmlspecialchars($base . '/assets/css/app.css?v=17', ENT_QUOTES, 'UTF-8') ?>"></head>
<body><main class="container container-wide"><div class="page-with-help"><div class="page-with-help__content">
<p><a href="<?= htmlspecialchars($base . '/admin/help-docs', ENT_QUOTES, 'UTF-8') ?>">← Dokumentationsregister</a> · <a class="button" href="<?= htmlspecialchars($base . '/admin/help-docs/edit?file=' . rawurlencode($document['file']), ENT_QUOTES, 'UTF-8') ?>">Bearbeiten</a> · <a class="button secondary" href="<?= htmlspecialchars($base . '/admin/help-docs/history?file=' . rawurlencode($document['file']), ENT_QUOTES, 'UTF-8') ?>">Versionen</a></p>
<section class="card workflow-panel">
<h2>Freigabestatus</h2>
<p>Aktueller Stand: <span class="workflow-badge workflow-badge--<?= htmlspecialchars($document['workflow']['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($document['workflow']['label'], ENT_QUOTES, 'UTF-8') ?></span> · <?= htmlspecialchars($document['workflow']['updated'], ENT_QUOTES, 'UTF-8') ?></p>
<form method="post" action="<?= htmlspecialchars($base . '/admin/help-docs/workflow', ENT_QUOTES, 'UTF-8') ?>" class="workflow-form">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars(\EasyDidak\Core\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="file" value="<?= htmlspecialchars($document['file'], ENT_QUOTES, 'UTF-8') ?>">
<label>Status<select name="status"><option value="draft">Entwurf</option><option value="review">in Prüfung</option><option value="approved">freigegeben</option><option value="published">veröffentlicht</option></select></label>
<label>Vermerk<input type="text" name="note" value="<?= htmlspecialchars($document['workflow']['note'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Prüfung, Freigabe oder Veröffentlichung begründen"></label>
<button type="submit">Status speichern</button></form></section>

<h1><?= htmlspecialchars($document['title'], ENT_QUOTES, 'UTF-8') ?></h1>
<section class="card"><dl><dt>Datei</dt><dd><code><?= htmlspecialchars($document['file'], ENT_QUOTES, 'UTF-8') ?></code></dd><dt>Status</dt><dd><span class="help-version__badge help-version__badge--<?= htmlspecialchars($document['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$document['status']] ?? 'unbekannt', ENT_QUOTES, 'UTF-8') ?></span></dd><dt>Version</dt><dd><?= htmlspecialchars($document['version'], ENT_QUOTES, 'UTF-8') ?></dd><dt>Geändert</dt><dd><?= htmlspecialchars($document['modified'], ENT_QUOTES, 'UTF-8') ?></dd><dt>Prüfsumme</dt><dd><code><?= htmlspecialchars($document['checksum'], ENT_QUOTES, 'UTF-8') ?></code></dd><dt>Größe</dt><dd><?= number_format($document['size']/1024, 1, ',', '.') ?> KB</dd></dl></section>
<section class="card"><h2>Enthaltene Überschriften</h2><?php if ($document['headings']===[]): ?><p>Keine Markdown-Überschriften gefunden.</p><?php else: ?><ol><?php foreach ($document['headings'] as $heading): ?><li><?= htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ol><?php endif; ?></section>
<section class="card"><h2>Markdown-Quelltext</h2><pre class="documentation-source"><code><?= htmlspecialchars($document['content'], ENT_QUOTES, 'UTF-8') ?></code></pre></section>
</div><?php require __DIR__ . '/../partials/context-help.php'; ?></div></main></body></html>
