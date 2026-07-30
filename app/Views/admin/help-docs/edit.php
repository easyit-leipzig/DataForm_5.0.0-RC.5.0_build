<?php
$base = defined('BASE_URL') ? BASE_URL : '';
$helpItems = [
    ['title' => 'Markdown bearbeiten', 'file' => 'PHASE_14_HILFEDOKUMENTATION_BEARBEITEN.md', 'heading' => 'Editor', 'fallback' => 'Bearbeiten Sie den Markdown-Quelltext. Vor jedem Speichern wird automatisch eine Sicherungskopie angelegt.'],
    ['title' => 'Sichere Speicherung', 'file' => 'PHASE_14_HILFEDOKUMENTATION_BEARBEITEN.md', 'heading' => 'Sicherung und Konfliktschutz', 'fallback' => 'Prüfsumme, CSRF-Schutz und atomare Speicherung verhindern unbemerkte Überschreibungen.'],
];
$saved = isset($_GET['saved']);
?>
<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title><link rel="stylesheet" href="<?= htmlspecialchars($base . '/assets/css/app.css?v=17', ENT_QUOTES, 'UTF-8') ?>">
<style>
.doc-editor{display:grid;grid-template-columns:minmax(0,1fr) minmax(320px,.8fr);gap:1rem}.doc-editor textarea{width:100%;min-height:70vh;font-family:Consolas,Monaco,monospace;line-height:1.45;tab-size:4}.doc-preview{max-height:70vh;overflow:auto;white-space:pre-wrap}.editor-actions{display:flex;gap:.65rem;flex-wrap:wrap;align-items:center}.notice-success{border-left:5px solid #198754}.notice-error{border-left:5px solid #b02a37}@media(max-width:1000px){.doc-editor{grid-template-columns:1fr}.doc-preview{max-height:none}}
</style></head><body><main class="container container-wide"><div class="page-with-help"><div class="page-with-help__content">
<p><a href="<?= htmlspecialchars($base . '/admin/help-docs', ENT_QUOTES, 'UTF-8') ?>">← Dokumentationsregister</a> · <a href="<?= htmlspecialchars($base . '/admin/help-docs/show?file=' . rawurlencode($document['file']), ENT_QUOTES, 'UTF-8') ?>">Leseansicht</a> · <a href="<?= htmlspecialchars($base . '/admin/help-docs/history?file=' . rawurlencode($document['file']), ENT_QUOTES, 'UTF-8') ?>">Versionen</a></p>
<h1><?= htmlspecialchars($document['title'], ENT_QUOTES, 'UTF-8') ?> bearbeiten</h1>
<?php if ($saved): ?><section class="card notice-success"><strong>Gespeichert.</strong> Sicherungskopie und Änderungsprotokoll wurden angelegt.</section><?php endif; ?>
<?php if (!empty($error)): ?><section class="card notice-error"><strong>Speichern nicht möglich:</strong> <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></section><?php endif; ?>
<section class="card"><p><strong>Datei:</strong> <code><?= htmlspecialchars($document['file'], ENT_QUOTES, 'UTF-8') ?></code> · <strong>Prüfsumme:</strong> <code><?= htmlspecialchars($document['checksum'], ENT_QUOTES, 'UTF-8') ?></code></p></section>
<form method="post" action="<?= htmlspecialchars($base . '/admin/help-docs/update', ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="file" value="<?= htmlspecialchars($document['file'], ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="checksum" value="<?= htmlspecialchars($document['checksum'], ENT_QUOTES, 'UTF-8') ?>">
<div class="doc-editor"><section class="card"><h2>Markdown-Editor</h2><textarea id="doc-content" name="content" required spellcheck="true"><?= htmlspecialchars($document['content'], ENT_QUOTES, 'UTF-8') ?></textarea><div class="editor-actions"><button type="submit">Dokumentation speichern</button><button type="button" class="secondary" id="preview-refresh">Vorschau aktualisieren</button><span id="editor-count"></span></div></section>
<section class="card"><h2>Live-Vorschau</h2><p><small>Die Vorschau zeigt den Text sicher und ohne ausführbares HTML.</small></p><div id="doc-preview" class="documentation-source doc-preview"></div></section></div></form>
</div><?php require __DIR__ . '/../partials/context-help.php'; ?></div></main>
<script>
(()=>{const input=document.getElementById('doc-content'), preview=document.getElementById('doc-preview'), count=document.getElementById('editor-count');function render(){preview.textContent=input.value;count.textContent=input.value.length.toLocaleString('de-DE')+' Zeichen';}input.addEventListener('input',render);document.getElementById('preview-refresh').addEventListener('click',render);render();})();
</script></body></html>
