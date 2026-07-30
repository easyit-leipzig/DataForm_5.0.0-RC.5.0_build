<?php
$base = defined('BASE_URL') ? BASE_URL : '';
$helpItems = [
    ['title' => 'Versionsverlauf', 'file' => 'PHASE_15_DOKUMENTATIONSVERSIONEN_VERGLEICHEN_WIEDERHERSTELLEN.md', 'heading' => 'Versionsverlauf', 'fallback' => 'Der Verlauf zeigt alle automatisch erzeugten Sicherungen der ausgewählten Dokumentation.'],
    ['title' => 'Wiederherstellung', 'file' => 'PHASE_15_DOKUMENTATIONSVERSIONEN_VERGLEICHEN_WIEDERHERSTELLEN.md', 'heading' => 'Wiederherstellen', 'fallback' => 'Vor der Wiederherstellung wird der aktuelle Stand erneut gesichert.'],
];
?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title><link rel="stylesheet" href="<?= htmlspecialchars($base . '/assets/css/app.css?v=17', ENT_QUOTES, 'UTF-8') ?>">
<style>.notice-success{border-left:5px solid #198754}.revision-actions{display:flex;gap:.5rem;flex-wrap:wrap}.revision-current{background:#eef7ff}.revision-warning{border-left:5px solid #b02a37}</style></head>
<body><main class="container container-wide"><div class="page-with-help"><div class="page-with-help__content">
<p><a href="<?= htmlspecialchars($base . '/admin/help-docs', ENT_QUOTES, 'UTF-8') ?>">← Dokumentationsregister</a> · <a href="<?= htmlspecialchars($base . '/admin/help-docs/show?file=' . rawurlencode($document['file']), ENT_QUOTES, 'UTF-8') ?>">Leseansicht</a> · <a href="<?= htmlspecialchars($base . '/admin/help-docs/edit?file=' . rawurlencode($document['file']), ENT_QUOTES, 'UTF-8') ?>">Bearbeiten</a></p>
<h1>Versionsverlauf: <?= htmlspecialchars($document['title'], ENT_QUOTES, 'UTF-8') ?></h1>
<?php if ($restored): ?><section class="card notice-success"><strong>Version wiederhergestellt.</strong> Der zuvor aktuelle Stand wurde automatisch als neue Sicherung abgelegt.</section><?php endif; ?>
<section class="card revision-current"><h2>Aktueller Stand</h2><p><strong>Datei:</strong> <code><?= htmlspecialchars($document['file'], ENT_QUOTES, 'UTF-8') ?></code><br><strong>Prüfsumme:</strong> <code><?= htmlspecialchars($document['checksum'], ENT_QUOTES, 'UTF-8') ?></code><br><strong>Geändert:</strong> <?= htmlspecialchars($document['modified'], ENT_QUOTES, 'UTF-8') ?></p></section>
<section class="card"><h2>Gesicherte Versionen</h2>
<?php if ($revisions === []): ?><p>Für dieses Dokument existieren noch keine Sicherungen. Eine Sicherung entsteht automatisch beim ersten Speichern im Editor.</p><?php else: ?>
<div class="table-scroll"><table><thead><tr><th>Zeitpunkt</th><th>Sicherung</th><th>Änderung</th><th>Größe</th><th>Aktionen</th></tr></thead><tbody>
<?php foreach ($revisions as $revision): ?><tr><td><?= htmlspecialchars((string)$revision['time'], ENT_QUOTES, 'UTF-8') ?></td><td><code><?= htmlspecialchars((string)$revision['backup'], ENT_QUOTES, 'UTF-8') ?></code></td><td><code><?= htmlspecialchars((string)$revision['before'], ENT_QUOTES, 'UTF-8') ?> → <?= htmlspecialchars((string)$revision['after'], ENT_QUOTES, 'UTF-8') ?></code><?php if (($revision['action'] ?? '') === 'restore'): ?><br><small>Wiederherstellung aus <?= htmlspecialchars((string)($revision['restored_from'] ?? ''), ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?></td><td><?= number_format(((int)$revision['bytes'])/1024, 1, ',', '.') ?> KB</td><td><div class="revision-actions"><a class="button secondary" href="<?= htmlspecialchars($base . '/admin/help-docs/compare?file=' . rawurlencode($document['file']) . '&backup=' . rawurlencode((string)$revision['backup']), ENT_QUOTES, 'UTF-8') ?>">Vergleichen</a></div></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
</div><?php require __DIR__ . '/../partials/context-help.php'; ?></div></main></body></html>
