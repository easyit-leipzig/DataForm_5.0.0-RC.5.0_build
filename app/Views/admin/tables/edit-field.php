<?php
$base=defined('BASE_URL')?BASE_URL:'';
function h4(mixed $v): string { return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
$type=strtoupper((string)($column['DATA_TYPE']??'VARCHAR'));
$length='';
if($type==='VARCHAR') $length=(string)($column['CHARACTER_MAXIMUM_LENGTH']??'');
if($type==='DECIMAL') $length=(string)($column['NUMERIC_PRECISION']??'10').','.(string)($column['NUMERIC_SCALE']??'2');
$name=(string)($old['field_name']??$column['COLUMN_NAME']??$field);
$type=(string)($old['field_type']??$type);
$length=(string)($old['field_length']??$length);
$default=(string)($old['default_value']??($column['COLUMN_DEFAULT']??''));
$nullable=array_key_exists('nullable',$old)?true:((string)($column['IS_NULLABLE']??'NO')==='YES');
$position=(string)($old['position']??'');
?><!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h4($title)?></title><link rel="stylesheet" href="<?=h4($base.'/assets/css/app.css?v=17')?>">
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
<p><a href="<?=h4($base.'/admin/tables/show?table='.rawurlencode($table))?>">← Tabellenstruktur</a></p>
<h1>Feld bearbeiten</h1><p>Tabelle: <code><?=h4($table)?></code> · bisheriges Feld: <code><?=h4($field)?></code></p>
<div class="card warning"><strong>Achtung:</strong> Eine Verringerung der Feldlänge oder ein ungeeigneter Typwechsel kann vorhandene Daten abschneiden oder die Änderung verhindern. Vor produktiven Änderungen ist eine Datenbanksicherung erforderlich.</div>
<?php if($error!==''):?><div class="card error"><?=h4($error)?></div><?php endif;?>
<?php if($column):?><form method="post" action="<?=h4($base.'/admin/tables/update-field')?>" class="card">
<input type="hidden" name="_csrf" value="<?=h4($csrf)?>"><input type="hidden" name="table" value="<?=h4($table)?>"><input type="hidden" name="original_field" value="<?=h4($field)?>">
<label>Feldname<input name="field_name" required pattern="[A-Za-z_][A-Za-z0-9_]{0,63}" value="<?=h4($name)?>"></label>
<label>Datentyp<select name="field_type"><?php foreach(['VARCHAR','TEXT','INT','BIGINT','DECIMAL','DATE','DATETIME','TINYINT'] as $t):?><option value="<?=$t?>" <?=$type===$t?'selected':''?>><?=$t?></option><?php endforeach;?></select></label>
<label>Länge oder Präzision<input name="field_length" value="<?=h4($length)?>" placeholder="255 oder 10,2"></label>
<label class="checkbox-label"><input type="checkbox" name="nullable" value="1" <?=$nullable?'checked':''?>> NULL erlaubt</label>
<label>Standardwert<input name="default_value" value="<?=h4($default)?>" placeholder="z. B. 0 oder CURRENT_TIMESTAMP"></label>
<label>Position<select name="position"><option value="">Position beibehalten</option><option value="__FIRST__" <?=$position==='__FIRST__'?'selected':''?>>An den Anfang</option><?php foreach($columns as $c): $cn=(string)$c['COLUMN_NAME']; if($cn===$field) continue;?><option value="<?=h4($cn)?>" <?=$position===$cn?'selected':''?>>Nach <?=h4($cn)?></option><?php endforeach;?></select></label>
<button type="submit">Feldänderung mit DataForm speichern</button>
</form><?php endif;?>
</div><?php $helpItems = [['title'=>'Feldänderung','file'=>'TUTORIAL_04_BESTEHENDE_FELDER_BEARBEITEN.md','heading'=>'Ziel','fallback'=>'Ändert Eigenschaften eines vorhandenen Feldes über das DataForm-Modul.'],['title'=>'Datensicherheit','file'=>'TUTORIAL_04_BESTEHENDE_FELDER_BEARBEITEN.md','heading'=>'Sicherheit','fallback'=>'Typwechsel oder kürzere Längen können Datenverlust verursachen.'],['title'=>'Position','file'=>'TUTORIAL_04_BESTEHENDE_FELDER_BEARBEITEN.md','heading'=>'Feldposition','fallback'=>'Das Feld kann an seiner Position bleiben, an den Anfang oder hinter ein anderes Feld verschoben werden.']]; require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main></body></html>