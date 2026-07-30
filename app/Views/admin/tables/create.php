<?php
$base = defined('BASE_URL') ? BASE_URL : '';
$oldNames = is_array($old['field_name'] ?? null) ? $old['field_name'] : ['name', 'description', 'active'];
$oldTypes = is_array($old['field_type'] ?? null) ? $old['field_type'] : ['VARCHAR', 'TEXT', 'TINYINT'];
$oldLengths = is_array($old['field_length'] ?? null) ? $old['field_length'] : ['150', '', ''];
$oldNullable = is_array($old['field_nullable'] ?? null) ? $old['field_nullable'] : [1 => '1'];
?><!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars($base . '/assets/css/app.css?v=17', ENT_QUOTES, 'UTF-8') ?>">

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
<body>
<main class="container container-wide"><div class="page-with-help"><div class="page-with-help__content">
    <p><a href="<?= htmlspecialchars($base . '/admin/tables', ENT_QUOTES, 'UTF-8') ?>">← Tabellenverwaltung</a></p>
    <h1>Neue Tabelle anlegen</h1>
    <p>Das Feld <code>id</code> wird automatisch als BIGINT-Primärschlüssel mit AUTO_INCREMENT erzeugt.</p>

    <?php if ($error !== ''): ?>
        <div class="card error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($base . '/admin/tables/store', ENT_QUOTES, 'UTF-8') ?>" class="card">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

        <label>
            Tabellenname
            <input type="text" name="table_name"
                   value="<?= htmlspecialchars((string)($old['table_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                   required pattern="[A-Za-z_][A-Za-z0-9_]{0,63}"
                   placeholder="beispielsweise subjects">
        </label>

        <h2>Startfelder</h2>
        <p class="muted">Leere Feldzeilen werden ignoriert. Weitere Felder können im nächsten Tutorial ergänzt werden.</p>

        <div id="field-list">
            <?php foreach ($oldNames as $i => $fieldName): ?>
                <div class="field-row">
                    <label>
                        Feldname
                        <input name="field_name[]" value="<?= htmlspecialchars((string)$fieldName, ENT_QUOTES, 'UTF-8') ?>"
                               pattern="[A-Za-z_][A-Za-z0-9_]{0,63}">
                    </label>
                    <label>
                        Datentyp
                        <select name="field_type[]">
                            <?php foreach (['VARCHAR','TEXT','INT','BIGINT','DECIMAL','DATE','DATETIME','TINYINT'] as $type): ?>
                                <option value="<?= $type ?>" <?= (($oldTypes[$i] ?? 'VARCHAR') === $type) ? 'selected' : '' ?>>
                                    <?= $type ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>
                        Länge/Präzision
                        <input name="field_length[]" value="<?= htmlspecialchars((string)($oldLengths[$i] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="255 oder 10,2">
                    </label>
                    <label class="checkbox-label">
                        <input type="checkbox" name="field_nullable[<?= (int)$i ?>]" value="1"
                            <?= isset($oldNullable[$i]) ? 'checked' : '' ?>>
                        NULL erlaubt
                    </label>
                </div>
            <?php endforeach; ?>
        </div>

        <button type="button" id="add-field">Weitere Feldzeile</button>
        <button type="submit">Tabelle mit DataForm anlegen</button>
    </form>
</div><?php $helpItems = [['title'=>'Tabellenname','file'=>'TUTORIAL_02_TABELLEN_MIT_DATAFORM_ANLEGEN.md','heading'=>'Tabellenname','fallback'=>'Nur Buchstaben, Zahlen und Unterstriche; der Name muss mit Buchstabe oder Unterstrich beginnen.'],['title'=>'Startfelder','file'=>'TUTORIAL_03_TABELLENSTRUKTUR_UND_FELDER.md','heading'=>'Felder','fallback'=>'Definiert Feldname, Datentyp, Länge und NULL-Eigenschaft.'],['title'=>'Primärschlüssel','file'=>'TUTORIAL_02_TABELLEN_MIT_DATAFORM_ANLEGEN.md','heading'=>'Automatischer Primärschlüssel','fallback'=>'Das Feld id wird automatisch erzeugt.']]; require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main>
<script>
(() => {
    const list = document.getElementById('field-list');
    const button = document.getElementById('add-field');
    button.addEventListener('click', () => {
        const index = list.children.length;
        const row = document.createElement('div');
        row.className = 'field-row';
        row.innerHTML = `
            <label>Feldname<input name="field_name[]" pattern="[A-Za-z_][A-Za-z0-9_]{0,63}"></label>
            <label>Datentyp
                <select name="field_type[]">
                    <option>VARCHAR</option><option>TEXT</option><option>INT</option>
                    <option>BIGINT</option><option>DECIMAL</option><option>DATE</option>
                    <option>DATETIME</option><option>TINYINT</option>
                </select>
            </label>
            <label>Länge/Präzision<input name="field_length[]" placeholder="255 oder 10,2"></label>
            <label class="checkbox-label">
                <input type="checkbox" name="field_nullable[${index}]" value="1"> NULL erlaubt
            </label>`;
        list.appendChild(row);
    });
})();
</script>
</body>
</html>
