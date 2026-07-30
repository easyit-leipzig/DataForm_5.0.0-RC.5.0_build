<?php
use EasyDidak\Core\Session;
$base=defined('BASE_URL')?BASE_URL:'';
$success=(string)Session::get('flash_success',''); Session::remove('flash_success');
$flashError=(string)Session::get('flash_error',''); Session::remove('flash_error');
?><!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=htmlspecialchars($title,ENT_QUOTES,'UTF-8')?></title><link rel="stylesheet" href="<?=htmlspecialchars($base.'/assets/css/app.css?v=17',ENT_QUOTES,'UTF-8')?>">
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
<p><a href="<?=htmlspecialchars($base.'/admin/tables',ENT_QUOTES,'UTF-8')?>">← Tabellenverwaltung</a></p>
<h1>Struktur: <code><?=htmlspecialchars($table,ENT_QUOTES,'UTF-8')?></code></h1>
<?php if($success!==''):?><div class="card success"><?=htmlspecialchars($success,ENT_QUOTES,'UTF-8')?></div><?php endif;?>
<?php if($flashError!==''):?><div class="card error"><?=htmlspecialchars($flashError,ENT_QUOTES,'UTF-8')?></div><?php endif;?>
<?php if($error!==''):?><div class="card error"><?=htmlspecialchars($error,ENT_QUOTES,'UTF-8')?></div><?php else:?>
<p><a class="button" href="<?=htmlspecialchars($base.'/admin/tables/add-field?table='.rawurlencode($table),ENT_QUOTES,'UTF-8')?>">Neues Feld ergänzen</a></p>
<div class="card"><div class="table-scroll"><table><thead><tr><th>Position</th><th>Feld</th><th>Typ</th><th>NULL</th><th>Standard</th><th>Schlüssel</th><th>Extra</th><th>Aktion</th></tr></thead><tbody>
<?php foreach($columns as $c): $locked=((string)$c['COLUMN_NAME']==='id'||(string)$c['COLUMN_KEY']==='PRI');?><tr>
<td><?=(int)$c['ORDINAL_POSITION']?></td><td><code><?=htmlspecialchars((string)$c['COLUMN_NAME'],ENT_QUOTES,'UTF-8')?></code></td><td><?=htmlspecialchars((string)$c['COLUMN_TYPE'],ENT_QUOTES,'UTF-8')?></td><td><?=htmlspecialchars((string)$c['IS_NULLABLE'],ENT_QUOTES,'UTF-8')?></td><td><?=htmlspecialchars((string)($c['COLUMN_DEFAULT']??''),ENT_QUOTES,'UTF-8')?></td><td><?=htmlspecialchars((string)$c['COLUMN_KEY'],ENT_QUOTES,'UTF-8')?></td><td><?=htmlspecialchars((string)$c['EXTRA'],ENT_QUOTES,'UTF-8')?></td>
<td><?php if($locked):?><span class="muted">geschützt</span><?php else:?>
<a href="<?=htmlspecialchars($base.'/admin/tables/edit-field?table='.rawurlencode($table).'&field='.rawurlencode((string)$c['COLUMN_NAME']),ENT_QUOTES,'UTF-8')?>">Bearbeiten</a>
<?php if((string)$c['COLUMN_KEY']===''):?> · <a class="danger-link" href="<?=htmlspecialchars($base.'/admin/tables/delete-field?table='.rawurlencode($table).'&field='.rawurlencode((string)$c['COLUMN_NAME']),ENT_QUOTES,'UTF-8')?>">Löschen</a><?php else:?> · <span class="muted">indexiert</span><?php endif;?>
<?php endif;?></td>

</tr><?php endforeach;?>
</tbody></table></div></div><?php endif;?>
</div><?php $helpItems = [
['title'=>'Tabellenstruktur','file'=>'TUTORIAL_03_TABELLENSTRUKTUR_UND_FELDER.md','heading'=>'Ziel','fallback'=>'Diese Seite zeigt alle Felder, Datentypen, Schlüssel und Feldeigenschaften der ausgewählten Tabelle.'],
['title'=>'Feld bearbeiten','file'=>'TUTORIAL_04_BESTEHENDE_FELDER_BEARBEITEN.md','heading'=>'Ziel','fallback'=>'Nicht geschützte Felder können bearbeitet und in ihrer Position verändert werden.'],
['title'=>'Feld löschen','file'=>'TUTORIAL_05_FELDER_SICHER_LOESCHEN.md','heading'=>'Sicherheitsmechanismen','fallback'=>'Das Löschen entfernt sämtliche Werte dieses Feldes dauerhaft und verlangt eine Bestätigung.']
]; require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main></body></html>