<?php
$base = defined('BASE_URL') ? BASE_URL : '';

$helpItems = [
    ['file' => 'TUTORIAL_10_RELATIONEN_DESIGNER.md', 'heading' => 'Neue Beziehung anlegen', 'title' => 'Beziehung anlegen', 'fallback' => 'Wählen Sie Haupttabelle, Quellfeld, Beziehungstyp und Zieltabelle passend zum realen Schema.'],
    ['file' => 'TUTORIAL_08_RELATIONEN_UND_AUSWAHLFELDER.md', 'heading' => 'Relationen und Auswahlfelder', 'title' => 'Ziel und Anzeige', 'fallback' => 'Die Wertspalte speichert den Schlüssel; die Anzeigespalte liefert die lesbare Beschriftung.'],
    ['file' => 'TUTORIAL_09_ECHTE_N_M_BEZIEHUNGEN.md', 'heading' => 'Zwischentabelle', 'title' => 'n:m-Zwischentabelle', 'fallback' => 'Bei n:m werden Quell- und Zielschlüssel in einer Zwischentabelle gespeichert.'],
];
?><!doctype html><html lang="de"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title) ?></title>
<link rel="stylesheet" href="<?= $base ?>/assets/css/app.css?v=17">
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
<h1>Neue Beziehung anlegen</h1>
<?php if ($error): ?><div class="card error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<form method="post" action="<?= $base ?>/admin/relations/store" class="card">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">

<h2>1. Grundangaben</h2>
<label>Bezeichnung
<input name="name" required maxlength="150" placeholder="Fächer einer Lehrveranstaltung"></label>

<div class="field-grid">
<label>Haupttabelle
<select name="source_table" required><option value="">Bitte auswählen</option>
<?php foreach ($tables as $table): ?><option value="<?= htmlspecialchars($table['name']) ?>"><?= htmlspecialchars($table['name']) ?></option><?php endforeach; ?>
</select></label>

<label>Quellfeld oder virtueller Feldname
<input name="source_field" required placeholder="subject_id oder subjects_selection">
<small>Bei 1:1 und 1:n muss das Feld real existieren. Bei n:m darf es ein virtueller Formularschlüssel sein.</small></label>

<label>Beziehungstyp
<select name="relation_type" required>
<option value="one_to_many">1:n</option>
<option value="one_to_one">1:1</option>
<option value="many_to_many">n:m</option>
</select></label>

<label>Widget
<select name="widget_type">
<option value="select">Auswahlliste</option>
<option value="radio">Radio-Gruppe</option>
<option value="many_to_many">Mehrfachauswahl (n:m)</option>
</select></label>
</div>

<h2>2. Zieltabelle</h2>
<div class="field-grid">
<label>Zieltabelle
<select name="target_table" required><option value="">Bitte auswählen</option>
<?php foreach ($tables as $table): ?><option value="<?= htmlspecialchars($table['name']) ?>"><?= htmlspecialchars($table['name']) ?></option><?php endforeach; ?>
</select></label>
<label>Wertspalte<input name="target_value_column" required placeholder="id"></label>
<label>Anzeigespalte<input name="target_label_column" required placeholder="name"></label>
<label>Leere Auswahl<input name="empty_option_label" placeholder="Bitte auswählen"></label>
</div>

<h2>3. n:m-Zwischentabelle</h2>
<p>Diese Angaben werden nur beim Typ n:m verwendet.</p>
<div class="field-grid">
<label>Zwischentabelle<input name="junction_table" placeholder="course_subject"></label>
<label>Lokale Schlüsselspalte<input name="junction_source_column" placeholder="course_id"></label>
<label>Zielschlüsselspalte<input name="junction_target_column" placeholder="subject_id"></label>
<label class="checkbox-line"><input type="checkbox" name="create_junction" value="1">
Zwischentabelle automatisch erzeugen</label>
</div>

<h2>4. Optional direkt anwenden</h2>
<label>DataForm
<select name="apply_form_id"><option value="">Noch nicht übertragen</option>
<?php foreach ($forms as $form): ?>
<option value="<?= (int)$form['id'] ?>"><?= htmlspecialchars($form['name']) ?> (<?= htmlspecialchars($form['table_name']) ?>)</option>
<?php endforeach; ?></select>
<small>Die DataForm muss zur ausgewählten Haupttabelle gehören.</small></label>

<button type="submit">Beziehung anlegen</button>
</form>

<div class="card"><h2>Wichtig</h2>
<p>Tabellen- und Spaltennamen werden beim Speichern gegen das reale Datenbankschema geprüft. Für eine automatisch erzeugte Zwischentabelle müssen beide Schlüsselspalten einfache Ganzzahl-, Zeichen- oder Varchar-Schlüssel sein.</p>
</div>
</div><?php require __DIR__ . '/../partials/context-help.php'; ?></div></main></body></html>
