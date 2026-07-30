<?php
use EasyDidak\Core\Session;
$base = defined('BASE_URL') ? BASE_URL : '';
$success = (string) Session::get('flash_success', '');
Session::remove('flash_success');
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
<main class="container container-wide">
    <p><a href="<?= htmlspecialchars($base . '/admin', ENT_QUOTES, 'UTF-8') ?>">← Administration</a></p>
    <div class="page-with-help"><div class="page-with-help__content">
    <h1>Tabellenverwaltung</h1>
    <p>Diese Ansicht wird durch das integrierte DataForm-Modul bereitgestellt.</p>

    <?php if ($success !== ''): ?>
        <div class="card success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="card error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <p>
        <a class="button" href="<?= htmlspecialchars($base . '/admin/tables/create', ENT_QUOTES, 'UTF-8') ?>">
            Neue Tabelle anlegen
        </a>
    </p>

    <div class="card">
        <h2>Vorhandene Tabellen</h2>
        <?php if (!$tables): ?>
            <p>Es wurden noch keine Tabellen gefunden.</p>
        <?php else: ?>
            <div class="table-scroll">
                <table>
                    <thead>
                    <tr>
                        <th>Tabellenname</th>
                        <th>Engine</th>
                        <th>Kollation</th>
                        <th>ungefähre Zeilenzahl</th>
                        <th>DataForms</th>
                        <th>Aktionen</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($tables as $table): ?>
                        <tr>
                            <td><a href="<?= htmlspecialchars($base . '/admin/tables/show?table=' . rawurlencode($table['name']), ENT_QUOTES, 'UTF-8') ?>"><code><?= htmlspecialchars($table['name'], ENT_QUOTES, 'UTF-8') ?></code></a></td>
                            <td><?= htmlspecialchars($table['engine'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($table['collation'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) $table['rows'] ?></td>
                            <td><?= (int) $table['forms'] ?></td>
                            <td class="table-actions">
                                <a href="<?= htmlspecialchars($base . '/admin/tables/show?table=' . rawurlencode($table['name']), ENT_QUOTES, 'UTF-8') ?>">Anzeigen</a>
                                <?php if (!str_starts_with($table['name'], 'dataform_')): ?>
                                <a href="<?= htmlspecialchars($base . '/admin/tables/rename?table=' . rawurlencode($table['name']), ENT_QUOTES, 'UTF-8') ?>">Umbenennen</a>
                                <a class="danger-link" href="<?= htmlspecialchars($base . '/admin/tables/delete?table=' . rawurlencode($table['name']), ENT_QUOTES, 'UTF-8') ?>">Löschen</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    </div>
    <?php $helpItems = [
        ['title'=>'Neue Tabelle anlegen','file'=>'TUTORIAL_02_TABELLEN_MIT_DATAFORM_ANLEGEN.md','heading'=>'Ziel dieses Schrittes','fallback'=>'Legt eine neue Datenbanktabelle über das DataForm-Modul an.'],
        ['title'=>'Tabellenliste','file'=>'TUTORIAL_03_TABELLENSTRUKTUR_UND_FELDER.md','heading'=>'Ziel','fallback'=>'Zeigt Tabellenname, Engine, Kollation, Zeilenzahl und verknüpfte DataForms.'],
        ['title'=>'Umbenennen und Löschen','file'=>'TUTORIAL_12_1_TABELLEN_CRUD_UMBENENNEN_MIT_DATAFORM_ERHALT.md','heading'=>'Ziel','fallback'=>'Umbenennen aktualisiert bekannte Verweise; Löschen ist dauerhaft.']
    ]; require dirname(__DIR__) . '/partials/context-help.php'; ?>
</div>
</main>
</body>
</html>
