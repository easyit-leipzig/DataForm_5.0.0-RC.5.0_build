<?php
use EasyDidak\Core\Session;
$base = defined('BASE_URL') ? BASE_URL : '';
$flashError = (string)Session::get('flash_error', '');
Session::remove('flash_error');
$total = array_sum($usage);
?><!doctype html>
<html lang="de"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title) ?></title>
<link rel="stylesheet" href="<?= htmlspecialchars($base . '/assets/css/app.css?v=17') ?>">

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
</head><body><main class="container container-wide"><div class="page-with-help"><div class="page-with-help__content">
<p><a href="<?= htmlspecialchars($base . '/admin/tables') ?>">← Tabellenverwaltung</a></p>
<h1>Tabelle umbenennen</h1>

<?php if ($error || $flashError): ?>
<div class="card error"><?= htmlspecialchars($error ?: $flashError) ?></div>
<?php endif; ?>

<div class="card">
<h2><code><?= htmlspecialchars($table) ?></code></h2>
<p>Beim Umbenennen bleiben Datensätze, Tabellenstruktur und DataForms erhalten. easyDidak aktualisiert außerdem alle bekannten zentralen Relations- und Feldverweise.</p>

<h3>Gefundene Verwendungen</h3>
<table>
<tr><th>DataForms</th><td><?= (int)($usage['forms'] ?? 0) ?></td></tr>
<tr><th>Relationen als Haupttabelle</th><td><?= (int)($usage['relation_sources'] ?? 0) ?></td></tr>
<tr><th>Relationen als Zieltabelle</th><td><?= (int)($usage['relation_targets'] ?? 0) ?></td></tr>
<tr><th>Relationen als Zwischentabelle</th><td><?= (int)($usage['junction_relations'] ?? 0) ?></td></tr>
<tr><th>DataForm-Feldrelationen</th><td><?= (int)($usage['field_relations'] ?? 0) ?></td></tr>
<tr><th>DataForm-Zwischentabellen</th><td><?= (int)($usage['field_junctions'] ?? 0) ?></td></tr>
<tr><th>Gesamt</th><td><strong><?= (int)$total ?></strong></td></tr>
</table>

<form method="post" action="<?= htmlspecialchars($base . '/admin/tables/update-table') ?>">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<input type="hidden" name="old_name" value="<?= htmlspecialchars($table) ?>">
<label>Neuer Tabellenname
<input name="new_name" required maxlength="64" pattern="[A-Za-z_][A-Za-z0-9_]{0,63}" placeholder="neuer_tabellenname">
</label>
<button type="submit">Tabelle und Verweise umbenennen</button>
</form>
</div>

<div class="card">
<h2>Sicherheitsverhalten</h2>
<p>Kann easyDidak die Metadaten nach der physischen Umbenennung nicht vollständig aktualisieren, wird eine Rückbenennung auf den bisherigen Namen versucht.</p>
</div>
</div><?php $helpItems = [['title'=>'Tabelle umbenennen','file'=>'TUTORIAL_12_1_TABELLEN_CRUD_UMBENENNEN_MIT_DATAFORM_ERHALT.md','heading'=>'Ziel','fallback'=>'Benennt die Tabelle um und aktualisiert bekannte DataForm- und Relationsverweise.'],['title'=>'Verwendungen','file'=>'TUTORIAL_12_1_TABELLEN_CRUD_UMBENENNEN_MIT_DATAFORM_ERHALT.md','heading'=>'Abhängigkeiten','fallback'=>'Die Übersicht zeigt, welche Metadaten vom Namen der Tabelle abhängen.']]; require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main></body></html>
