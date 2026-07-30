<?php $base=defined('BASE_URL')?BASE_URL:''; ?><!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=htmlspecialchars($title)?></title><link rel="stylesheet" href="<?=htmlspecialchars($base.'/assets/css/app.css?v=17')?>">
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
<p><a href="<?=htmlspecialchars($base.'/admin/tables/show?table='.rawurlencode($table))?>">← Tabellenstruktur</a></p><h1>Feld ergänzen: <code><?=htmlspecialchars($table)?></code></h1>
<?php if($error!==''):?><div class="card error"><?=htmlspecialchars($error)?></div><?php endif;?>
<form class="card" method="post" action="<?=htmlspecialchars($base.'/admin/tables/store-field')?>"><input type="hidden" name="_csrf" value="<?=htmlspecialchars($csrf)?>"><input type="hidden" name="table" value="<?=htmlspecialchars($table)?>">
<label>Feldname<input required name="field_name" pattern="[A-Za-z_][A-Za-z0-9_]{0,63}" value="<?=htmlspecialchars((string)($old['field_name']??''))?>"></label>
<label>Datentyp<select name="field_type"><?php foreach(['VARCHAR','TEXT','INT','BIGINT','DECIMAL','DATE','DATETIME','TINYINT'] as $t):?><option <?=($old['field_type']??'VARCHAR')===$t?'selected':''?>><?=$t?></option><?php endforeach;?></select></label>
<label>Länge/Präzision<input name="field_length" placeholder="255 oder 10,2" value="<?=htmlspecialchars((string)($old['field_length']??''))?>"></label>
<label>Standardwert<input name="default_value" placeholder="z. B. 0 oder CURRENT_TIMESTAMP" value="<?=htmlspecialchars((string)($old['default_value']??''))?>"></label>
<label>Position nach Feld<select name="after_field"><option value="">am Tabellenende</option><?php foreach($columns as $c):$n=(string)$c['COLUMN_NAME'];?><option value="<?=htmlspecialchars($n)?>" <?=($old['after_field']??'')===$n?'selected':''?>>nach <?=htmlspecialchars($n)?></option><?php endforeach;?></select></label>
<label class="checkbox-label"><input type="checkbox" name="nullable" value="1" <?=isset($old['nullable'])?'checked':''?>> NULL erlaubt</label>
<button type="submit">Feld mit DataForm ergänzen</button></form>
</div><?php $helpItems = [['title'=>'Feldname','file'=>'TUTORIAL_03_TABELLENSTRUKTUR_UND_FELDER.md','heading'=>'Feld ergänzen','fallback'=>'Der Feldname muss innerhalb der Tabelle eindeutig sein.'],['title'=>'Datentyp und Länge','file'=>'TUTORIAL_03_TABELLENSTRUKTUR_UND_FELDER.md','heading'=>'Datentyp','fallback'=>'Wähle Typ und gegebenenfalls Länge oder Präzision passend zu den Daten.'],['title'=>'Position und NULL','file'=>'TUTORIAL_03_TABELLENSTRUKTUR_UND_FELDER.md','heading'=>'Position','fallback'=>'Legt Position, Standardwert und NULL-Zulässigkeit fest.']]; require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main></body></html>