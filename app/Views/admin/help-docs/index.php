<?php
$base = defined('BASE_URL') ? BASE_URL : '';
$workflowLabels = ['draft'=>'Entwurf','review'=>'in Prüfung','approved'=>'freigegeben','published'=>'veröffentlicht'];
$statusLabels = ['current' => 'aktuell', 'review' => 'prüfen', 'outdated' => 'veraltet', 'missing' => 'Quelle fehlt'];
$helpItems = [
    ['title' => 'Dokumentationsregister', 'file' => 'PHASE_12_VERSIONIERTE_DOKUMENTATIONSHILFE.md', 'heading' => 'Ziel', 'fallback' => 'Diese Seite bündelt alle Tutorial-, Phasen- und technischen Dokumentationsdateien und zeigt ihren Aktualitätsstand.'],
    ['title' => 'Statusfilter', 'file' => 'PHASE_12_VERSIONIERTE_DOKUMENTATIONSHILFE.md', 'heading' => 'Aktualitätsstatus', 'fallback' => 'Mit dem Statusfilter lassen sich aktuelle, zu prüfende und veraltete Dokumente gezielt anzeigen.'],
];
?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title><link rel="stylesheet" href="<?= htmlspecialchars($base . '/assets/css/app.css?v=17', ENT_QUOTES, 'UTF-8') ?>"></head>
<body><main class="container container-wide"><div class="page-with-help"><div class="page-with-help__content">
<p><a href="<?= htmlspecialchars($base . '/admin', ENT_QUOTES, 'UTF-8') ?>">← Administration</a></p>
<header class="page-header"><h1>Hilfedokumentation verwalten</h1><p class="page-intro">Zentrales Register aller eingebundenen Dokumentationsquellen mit Suche, Statusfilter und Detailansicht.</p></header>
<section class="help-doc-summary" aria-label="Dokumentationsübersicht">
<div class="card"><strong><?= (int)$summary['total'] ?></strong><span>Dokumente</span></div>
<div class="card"><strong><?= (int)$summary['current'] ?></strong><span>aktuell</span></div>
<div class="card"><strong><?= (int)$summary['review'] ?></strong><span>prüfen</span></div>
<div class="card"><strong><?= (int)$summary['outdated'] ?></strong><span>veraltet</span></div>
</section>
<form method="get" action="<?= htmlspecialchars($base . '/admin/help-docs', ENT_QUOTES, 'UTF-8') ?>" class="card help-doc-filter">
<label>Volltextsuche<input type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>" placeholder="Dateiname, Titel oder Inhalt"></label>
<label>Dokumentalter<select name="status"><option value="">alle</option><?php foreach ($statusLabels as $key=>$label): ?><option value="<?= $key ?>" <?= $statusFilter===$key?'selected':'' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label><label>Freigabestatus<select name="workflow"><option value="">alle</option><?php foreach ($workflowLabels as $key=>$label): ?><option value="<?= $key ?>" <?= ($workflowFilter ?? '')===$key?'selected':'' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
<button type="submit">Filtern</button><a class="button secondary" href="<?= htmlspecialchars($base . '/admin/help-docs', ENT_QUOTES, 'UTF-8') ?>">Zurücksetzen</a>
</form>
<div class="table-scroll"><table><thead><tr><th>Dokument</th><th>Aktualität</th><th>Freigabe</th><th>Version</th><th>Überschriften</th><th>Größe</th><th>Aktion</th></tr></thead><tbody>
<?php if ($documents===[]): ?><tr><td colspan="7">Keine Dokumentationsdateien entsprechen dem Filter.</td></tr><?php endif; ?>
<?php foreach ($documents as $document): ?><tr>
<td><strong><?= htmlspecialchars($document['title'], ENT_QUOTES, 'UTF-8') ?></strong><br><code><?= htmlspecialchars($document['file'], ENT_QUOTES, 'UTF-8') ?></code></td>
<td><span class="help-version__badge help-version__badge--<?= htmlspecialchars($document['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$document['status']] ?? 'unbekannt', ENT_QUOTES, 'UTF-8') ?></span></td><td><span class="workflow-badge workflow-badge--<?= htmlspecialchars($document['workflow']['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($document['workflow']['label'], ENT_QUOTES, 'UTF-8') ?></span></td>
<td><?= htmlspecialchars($document['modified'], ENT_QUOTES, 'UTF-8') ?><br><small><?= htmlspecialchars($document['checksum'], ENT_QUOTES, 'UTF-8') ?></small></td>
<td><?= (int)$document['headings'] ?></td><td><?= number_format($document['size']/1024, 1, ',', '.') ?> KB</td>
<td><a href="<?= htmlspecialchars($base . '/admin/help-docs/show?file=' . rawurlencode($document['file']), ENT_QUOTES, 'UTF-8') ?>">Öffnen</a> · <a href="<?= htmlspecialchars($base . '/admin/help-docs/edit?file=' . rawurlencode($document['file']), ENT_QUOTES, 'UTF-8') ?>">Bearbeiten</a> · <a href="<?= htmlspecialchars($base . '/admin/help-docs/history?file=' . rawurlencode($document['file']), ENT_QUOTES, 'UTF-8') ?>">Versionen</a></td>
</tr><?php endforeach; ?></tbody></table></div>
<section class="card"><h2>Letzte Dokumentationsänderungen</h2><?php if (($history ?? []) === []): ?><p>Noch keine Änderungen über den Editor protokolliert.</p><?php else: ?><div class="table-scroll"><table><thead><tr><th>Zeit</th><th>Datei</th><th>Prüfsumme</th><th>Sicherung</th></tr></thead><tbody><?php foreach ($history as $entry): ?><tr><td><?= htmlspecialchars((string)$entry['time'], ENT_QUOTES, 'UTF-8') ?></td><td><code><?= htmlspecialchars((string)$entry['file'], ENT_QUOTES, 'UTF-8') ?></code></td><td><code><?= htmlspecialchars((string)$entry['before'], ENT_QUOTES, 'UTF-8') ?> → <?= htmlspecialchars((string)$entry['after'], ENT_QUOTES, 'UTF-8') ?></code></td><td><code><?= htmlspecialchars((string)$entry['backup'], ENT_QUOTES, 'UTF-8') ?></code></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
</div><?php require __DIR__ . '/../partials/context-help.php'; ?></div></main></body></html>
