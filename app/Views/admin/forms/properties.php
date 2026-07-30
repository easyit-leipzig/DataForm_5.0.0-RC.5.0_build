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
<body><main class="container"><div class="page-with-help"><div class="page-with-help__content">
<p><a href="<?= $base ?>/admin/forms">← DataForms</a></p>
<h1>DataForm-Eigenschaften</h1>
<p><code><?= htmlspecialchars($form['table_name']) ?></code> – ID <?= (int)$form['id'] ?></p>
<?php if ($success): ?><div class="card success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="card error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<form method="post" action="<?= $base ?>/admin/forms/update-properties" class="card">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<input type="hidden" name="form_id" value="<?= (int)$form['id'] ?>">
<h2>Allgemeine Eigenschaften</h2>
<div class="field-grid">
<label>Interner DataForm-Name<input name="name" required maxlength="150" value="<?= htmlspecialchars($form['name']) ?>"></label>
<label>Sichtbarer Formulartitel<input name="form_title" maxlength="200" value="<?= htmlspecialchars((string)($form['form_title']??'')) ?>" placeholder="<?= htmlspecialchars($form['name']) ?>"></label>
<label>Speichern-Schaltfläche<input name="submit_label" maxlength="100" value="<?= htmlspecialchars((string)($form['submit_label']??'Speichern')) ?>"></label>
<label>Datensätze pro Seite<input type="number" name="records_per_page" min="5" max="200" value="<?= (int)($form['records_per_page']??20) ?>"></label>
<label>Optionale CSS-Klasse<input name="css_class" maxlength="120" value="<?= htmlspecialchars((string)($form['css_class']??'')) ?>" placeholder="compact-form"></label>
</div>
<label>Beschreibung<textarea name="description" rows="4"><?= htmlspecialchars((string)$form['description']) ?></textarea></label>
<label>Eigene Erfolgsmeldung<textarea name="success_message" rows="3" maxlength="500"><?= htmlspecialchars((string)($form['success_message']??'')) ?></textarea></label>

<h2>Status und Berechtigungen</h2>
<div class="checkbox-grid">
<label><input type="checkbox" name="is_active" value="1" <?= (int)$form['is_active']===1?'checked':'' ?>> DataForm aktiv</label>
<label><input type="checkbox" name="show_description" value="1" <?= (int)($form['show_description']??1)===1?'checked':'' ?>> Beschreibung anzeigen</label>
<label><input type="checkbox" name="allow_create" value="1" <?= (int)($form['allow_create']??1)===1?'checked':'' ?>> Datensätze anlegen</label>
<label><input type="checkbox" name="allow_update" value="1" <?= (int)($form['allow_update']??1)===1?'checked':'' ?>> Datensätze bearbeiten</label>
<label><input type="checkbox" name="allow_delete" value="1" <?= (int)($form['allow_delete']??1)===1?'checked':'' ?>> Datensätze löschen</label>
</div>
<button type="submit">Eigenschaften speichern</button>
</form>

<div class="card">
<h2>DataForm duplizieren</h2>
<p>Die Kopie übernimmt sämtliche Eigenschaften, Feldtypen und Relationskonfigurationen. Sie wird zunächst inaktiv angelegt.</p>
<form method="post" action="<?= $base ?>/admin/forms/duplicate">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<input type="hidden" name="form_id" value="<?= (int)$form['id'] ?>">
<label>Name der Kopie<input name="new_name" required maxlength="150" value="<?= htmlspecialchars($form['name'].' – Kopie') ?>"></label>
<button type="submit">DataForm duplizieren</button>
</form>
</div>

<div class="card danger-zone">
<h2>DataForm löschen</h2>
<p>Gelöscht werden nur die DataForm und ihre Feldkonfiguration. Die zugrunde liegende Tabelle und ihre Datensätze bleiben erhalten.</p>
<form method="post" action="<?= $base ?>/admin/forms/delete">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<input type="hidden" name="form_id" value="<?= (int)$form['id'] ?>">
<label>Zur Bestätigung den DataForm-Namen eingeben
<input name="confirmation" required autocomplete="off" placeholder="<?= htmlspecialchars($form['name']) ?>"></label>
<button type="submit" class="danger">DataForm endgültig löschen</button>
</form>
</div>
</div><?php $helpItems = [
['title'=>'Allgemeine Eigenschaften','file'=>'TUTORIAL_12_2_DATAFORM_EIGENSCHAFTEN_CRUD.md','heading'=>'Allgemeine Eigenschaften','fallback'=>'Titel, Schaltflächenbeschriftung, Seitengröße und CSS-Klasse steuern die Darstellung.'],
['title'=>'Status und CRUD-Rechte','file'=>'TUTORIAL_12_2_DATAFORM_EIGENSCHAFTEN_CRUD.md','heading'=>'CRUD-Eigenschaften','fallback'=>'Aktivierung sowie Anlegen, Bearbeiten und Löschen können je DataForm getrennt freigegeben werden.'],
['title'=>'Duplizieren','file'=>'TUTORIAL_12_2_DATAFORM_EIGENSCHAFTEN_CRUD.md','heading'=>'Duplizieren','fallback'=>'Eine Kopie übernimmt Eigenschaften, Felder und Relationsangaben und startet inaktiv.'],
['title'=>'Löschen','file'=>'TUTORIAL_12_2_DATAFORM_EIGENSCHAFTEN_CRUD.md','heading'=>'Löschen','fallback'=>'Gelöscht wird nur die DataForm-Konfiguration; Tabelle und Datensätze bleiben erhalten.']]; require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main></body></html>
