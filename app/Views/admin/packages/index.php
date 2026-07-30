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
<body><main class="container container-wide">
<p><a href="<?= $base ?>/admin">← Administration</a></p>
<h1>DataForm-Paketmanager</h1>
<p>Eine fertige DataForm kann als easyDidak-Import oder als eigenständige CRUD-Anwendung exportiert werden.</p>
<?php if ($error): ?><div class="card error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if (!empty($success)): ?><div class="card ok"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if (empty($packageCapabilities['fileinfo']) || empty($packageCapabilities['uploads'])): ?>
<div class="card error"><strong>Paketimport gesperrt:</strong> Die sichere Dateiprüfung ist nicht vollständig verfügbar. Öffnen Sie das <a href="<?= htmlspecialchars($base . '/admin/system-check') ?>">Diagnosecenter</a> und aktivieren Sie ext-fileinfo sowie file_uploads.</div>
<?php endif; ?>
<?php if (empty($packageCapabilities['zip'])): ?>
<div class="card"><strong>Hinweis:</strong> ext-zip ist nicht aktiv. Der DataForm-Paketimport bleibt nutzbar, der PHP-Release-Build benötigt jedoch <code>build_release.bat</code>/<code>build_release.ps1</code> oder die Aktivierung von <code>extension=zip</code>.</div>
<?php endif; ?>


<div class="page-with-help">
<div class="page-with-help__content">

<div class="card" id="installations">
<h2>Installationshistorie und Rollback</h2>
<?php if (empty($installations)): ?>
<p>Noch keine Paketinstallation protokolliert.</p>
<?php else: ?>
<div class="table"><table>
<thead><tr><th>ID</th><th>Zeitpunkt</th><th>DataForm</th><th>Paket</th><th>Status</th><th>Aktion</th></tr></thead>
<tbody>
<?php foreach ($installations as $installation): ?>
<tr>
<td><?= (int)$installation['id'] ?></td>
<td><?= htmlspecialchars((string)$installation['installed_at']) ?></td>
<td><strong><?= htmlspecialchars((string)$installation['form_name']) ?></strong><br><small><?= htmlspecialchars((string)$installation['table_name']) ?></small></td>
<td><code><?= htmlspecialchars(substr((string)$installation['package_id'],0,16)) ?>…</code><br><small><?= htmlspecialchars((string)$installation['package_version']) ?></small></td>
<td><?= htmlspecialchars((string)$installation['status']) ?></td>
<td><a href="<?= $base ?>/admin/packages/installation-detail?id=<?= (int)$installation['id'] ?>">Details</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>

<?php if (!empty($installationDetail)): ?>
<hr>
<h3>Installationsdetails #<?= (int)$installationDetail['id'] ?></h3>
<dl>
<dt>Status</dt><dd><?= htmlspecialchars((string)$installationDetail['status']) ?></dd>
<dt>DataForm</dt><dd><?= htmlspecialchars((string)$installationDetail['form_name']) ?></dd>
<dt>Tabelle</dt><dd><code><?= htmlspecialchars((string)$installationDetail['table_name']) ?></code></dd>
<dt>Paket-ID</dt><dd><code><?= htmlspecialchars((string)$installationDetail['package_id']) ?></code></dd>
<dt>Installiert</dt><dd><?= htmlspecialchars((string)$installationDetail['installed_at']) ?></dd>
<?php if (!empty($installationDetail['rolled_back_at'])): ?>
<dt>Zurückgenommen</dt><dd><?= htmlspecialchars((string)$installationDetail['rolled_back_at']) ?></dd>
<?php endif; ?>
</dl>
<?php if (!empty($installationDetail['error_message'])): ?>
<p class="error"><?= htmlspecialchars((string)$installationDetail['error_message']) ?></p>
<?php endif; ?>

<?php if ((string)$installationDetail['status']==='success' && empty($installationDetail['rolled_back_at'])): ?>
<form method="post" action="<?= $base ?>/admin/packages/rollback">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<input type="hidden" name="installation_id" value="<?= (int)$installationDetail['id'] ?>">
<label>Rollback-Schlüssel
<input name="rollback_token" required autocomplete="off">
</label>
<label><input type="checkbox" name="drop_created_tables" value="1"> Vom Paket neu angelegte Tabellen ebenfalls löschen</label>
<label>Zur Bestätigung <code>ZURÜCKNEHMEN</code> eingeben
<input name="confirmation" required autocomplete="off">
</label>
<button type="submit">Installation zurücknehmen</button>
</form>
<?php endif; ?>

<details>
<summary>Vorschauprotokoll</summary>
<pre><?= htmlspecialchars(json_encode($installationDetail['preview_json_decoded'],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?: '{}') ?></pre>
</details>
<details>
<summary>Installations- oder Rollback-Ergebnis</summary>
<pre><?= htmlspecialchars(json_encode($installationDetail['rollback_result_json_decoded'] ?? $installationDetail['result_json_decoded'],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?: '{}') ?></pre>
</details>
<?php endif; ?>
</div>

<div class="card" id="import">
<h2>Zentraler Paketimport</h2>
<p>Ein easyDidak-Importpaket kann hier hochgeladen werden. Die Datei wird nicht ausgeführt, sondern als Text gelesen, dekodiert und anhand des Manifests sowie der SHA-256-Prüfsummen geprüft.</p>

<?php if (empty($importPreview)): ?>
<form method="post" action="<?= $base ?>/admin/packages/import-preview" enctype="multipart/form-data">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<label>easyDidak-Importpaket
<input type="hidden" name="MAX_FILE_SIZE" value="10485760">
                <input type="file" name="package_file" accept=".php,.edpkg,application/x-httpd-php,text/x-php,application/octet-stream" accept=".php,application/x-httpd-php,text/plain" required>
</label>
<p><small>Maximale Dateigröße: 10 MiB. Standalone-Pakete werden nicht als zentrale Importe akzeptiert.</small></p>
<button type="submit" <?= (empty($packageCapabilities['fileinfo']) || empty($packageCapabilities['uploads'])) ? 'disabled aria-disabled="true"' : '' ?>>Paket hochladen und prüfen</button>
</form>
<?php else: ?>
<?php $preview=$importPreview['preview']; $meta=$importPreview['manifest']; ?>
<h3>Geprüftes Paket</h3>
<dl>
<dt>Datei</dt><dd><?= htmlspecialchars((string)$importPreview['filename']) ?></dd>
<dt>Dateigröße</dt><dd><?= number_format((int)$importPreview['size'],0,',','.') ?> Byte</dd>
<dt>Datei-SHA-256</dt><dd><code style="word-break:break-all"><?= htmlspecialchars((string)$importPreview['sha256']) ?></code></dd>
<dt>Paket-ID</dt><dd><code><?= htmlspecialchars((string)$meta['package_id']) ?></code></dd>
<dt>Generator</dt><dd><?= htmlspecialchars((string)$meta['generator']['version']) ?></dd>
</dl>

<h3>Inhalt</h3>
<p>
<?= (int)$preview['summary']['forms'] ?> DataForm ·
<?= (int)$preview['summary']['fields'] ?> Felder ·
<?= (int)$preview['summary']['relations'] ?> Relationen ·
<?= (int)$preview['summary']['tables'] ?> Tabellen
</p>

<h3>Konflikte</h3>
<?php if ($preview['conflicts']): ?>
<ul>
<?php foreach ($preview['conflicts'] as $conflict): ?>
<li><strong><?= htmlspecialchars(strtoupper((string)$conflict['type'])) ?>:</strong>
<?= htmlspecialchars((string)$conflict['object']) ?>
<code><?= htmlspecialchars((string)$conflict['name']) ?></code> –
<?= htmlspecialchars((string)$conflict['message']) ?></li>
<?php endforeach; ?>
</ul>
<?php else: ?><p>Keine Konflikte erkannt.</p><?php endif; ?>

<h3>Geplante Tabellenaktionen</h3>
<ul>
<?php foreach ($preview['actions'] as $action): ?>
<li><?= htmlspecialchars((string)$action['object']) ?>
<code><?= htmlspecialchars((string)$action['name']) ?></code>:
<?= htmlspecialchars((string)$action['action']) ?></li>
<?php endforeach; ?>
</ul>

<?php if ($preview['can_install']): ?>
<form method="post" action="<?= $base ?>/admin/packages/import-install">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<input type="hidden" name="import_token" value="<?= htmlspecialchars((string)$importPreview['token']) ?>">
<label><input type="checkbox" name="install_tables" value="1" checked> Fehlende Paket- und Abhängigkeitstabellen anlegen</label>
<label><input type="checkbox" name="replace_existing_form" value="1"> Gleichnamige DataForm ersetzen</label>
<label>Zur Bestätigung <code>INSTALLIEREN</code> eingeben
<input name="confirmation" required autocomplete="off">
</label>
<button type="submit">Geprüftes Paket installieren</button>
</form>
<?php else: ?>
<p class="error">Die Installation ist wegen blockierender Konflikte nicht freigegeben.</p>
<?php endif; ?>

<form method="post" action="<?= $base ?>/admin/packages/import-cancel">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<button type="submit">Vorbereiteten Import verwerfen</button>
</form>
<?php endif; ?>

<?php if (!empty($importResult)): ?>
<div class="card ok">
<h3>Installation abgeschlossen</h3>
<p>Installationsprotokoll-ID: <code><?= (int)$importResult['log_id'] ?></code></p>
<p>Neue DataForm-ID: <code><?= (int)$importResult['form_id'] ?></code></p>
<p>Neu erzeugte Tabellen: <?= count($importResult['created_tables']) ?></p>
<p>Neu eingefügte Paketdatensätze: <?= (int)($importResult['inserted_row_count'] ?? 0) ?></p>
<p>Bereits vorhandene und übersprungene Datensätze: <?= (int)($importResult['skipped_row_count'] ?? 0) ?></p>
<?php if (!empty($importResult['data_warnings'])): ?>
<ul>
<?php foreach ($importResult['data_warnings'] as $warning): ?>
<li><?= htmlspecialchars((string)$warning) ?></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<p>Rollback-Schlüssel:</p>
<p><code style="word-break:break-all"><?= htmlspecialchars((string)$importResult['rollback_token']) ?></code></p>
<p><strong>Bewahren Sie den Rollback-Schlüssel sicher auf.</strong></p>
</div>
<?php endif; ?>
</div>

<form method="post" action="<?= $base ?>/admin/packages/export">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">

<div class="card">
<h2>1. DataForm auswählen</h2>
<label>DataForm
<select name="form_id" required>
<option value="">Bitte auswählen</option>
<?php foreach ($forms as $form): ?>
<option value="<?= (int)$form['id'] ?>"><?= htmlspecialchars($form['name']) ?> — <?= htmlspecialchars($form['table_name']) ?> (<?= (int)$form['field_count'] ?> Felder)</option>
<?php endforeach; ?>
</select>
</label>
</div>

<div class="card">
<h2>2. Paketart</h2>
<label><input type="radio" name="package_mode" value="import" checked>
<strong>easyDidak-Importpaket</strong> – installiert die DataForm in eine vorhandene easyDidak-Installation.</label>
<label><input type="radio" name="package_mode" value="standalone">
<strong>Standalone-Paket</strong> – erzeugt eine eigenständige CRUD-Anwendung mit Runtime, Installer und CSS.</label>
</div>

<div class="card">
<h2>3. Optionen</h2>
<div class="checkbox-grid">
<label><input type="checkbox" name="install_table" value="1" checked> Zieltabelle bei Bedarf installieren</label>
<label><input type="checkbox" name="include_seed_data" value="1"> Bis zu 500 Datensätze der Haupttabelle übernehmen</label>
<label><input type="checkbox" name="include_relation_data" value="1"> Direkte Relationstabellen und bis zu 500 Stammdatensätze übernehmen</label>
<label><input type="checkbox" name="include_dependency_data" value="1"> Rekursive Abhängigkeitstabellen einschließlich Daten übernehmen</label>
<label><input type="checkbox" name="replace_existing_form" value="1"> Gleichnamige easyDidak-DataForm ersetzen</label>
<label>Maximale Abhängigkeitstiefe
<input type="number" name="dependency_depth" value="5" min="0" max="12">
</label>
<label>Maximale Datensätze je Abhängigkeitstabelle
<input type="number" name="dependency_row_limit" value="500" min="1" max="5000">
</label>
</div>
<button type="submit">Paket erzeugen</button>
</div>
</form>


<div class="card">
<h2>Paketregister und Exportnachweise</h2>
<?php if (!$exports): ?>
<p>Noch kein Paketexport registriert.</p>
<?php else: ?>
<div class="table">
<table>
<thead>
<tr>
<th>ID</th>
<th>Zeitpunkt</th>
<th>DataForm</th>
<th>Typ</th>
<th>Datei</th>
<th>Größe</th>
<th>Datei-SHA-256</th>
<th>Inhalt</th>
<th>Nachweis</th>
</tr>
</thead>
<tbody>
<?php foreach ($exports as $export): ?>
<tr>
<td><?= (int)$export['id'] ?></td>
<td><?= htmlspecialchars((string)$export['exported_at']) ?></td>
<td>
<strong><?= htmlspecialchars((string)$export['form_name']) ?></strong><br>
<small><?= htmlspecialchars((string)$export['table_name']) ?></small>
</td>
<td><?= htmlspecialchars((string)$export['package_type']) ?></td>
<td><?= htmlspecialchars((string)$export['filename']) ?></td>
<td><?= number_format((int)$export['file_size_bytes'], 0, ',', '.') ?> Byte</td>
<td><code title="<?= htmlspecialchars((string)$export['file_sha256']) ?>"><?= htmlspecialchars(substr((string)$export['file_sha256'], 0, 16)) ?>…</code></td>
<td>
<?= (int)$export['content_forms'] ?> Formulare ·
<?= (int)$export['content_fields'] ?> Felder ·
<?= (int)$export['content_tables'] ?> Tabellen
</td>
<td><a href="<?= $base ?>/admin/packages/receipt?id=<?= (int)$export['id'] ?>">TXT herunterladen</a></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>
</div>

<div class="card">
<h2>Paketmanifest und Vorprüfung</h2>
<p>Jedes neu erzeugte Paket besitzt einen Manifestumschlag der Version <code>2.0</code>. Vor der Installation werden geprüft:</p>
<ul>
<li>Pakettyp und Manifestversion,</li>
<li>SHA-256-Prüfsummen von Manifest und Nutzlast,</li>
<li>PHP-Mindestversion und erforderliche Erweiterungen,</li>
<li>MariaDB-/MySQL-Mindestversion,</li>
<li>beim Importpaket die unterstützte easyDidak-Version.</li>
</ul>
<p>Beschädigte, veränderte oder nicht freigegebene Pakete werden vor der Schemaänderung blockiert.</p>
</div>

<div class="card">
<h2>Rekursive Abhängigkeitsanalyse</h2>
<p>Der Resolver verfolgt DataForm-Felder und zentrale Relationsdefinitionen über mehrere Ebenen. Er berücksichtigt:</p>
<ul>
<li>direkte Relationstabellen,</li>
<li>n:m-Zwischentabellen,</li>
<li>Quell- und Zieltabellen zentraler Relationen,</li>
<li>weitere DataForms auf gefundenen Tabellen,</li>
<li>deren Felder und Folgerelationen,</li>
<li>Zyklen und bereits besuchte Tabellen.</li>
</ul>
<p>Die Tiefenbegrenzung verhindert unbegrenzt große Pakete. Der Standardwert beträgt fünf Ebenen.</p>
</div>

<div class="card">
<h2>Standalone-Paketinhalt</h2>
<ul>
<li>selbstinstallierende Datei <code>[dataformname]_standalone.php</code></li>
<li>eigenständige PDO-Datenbankanbindung</li>
<li>Formularanzeige und Datensatzliste</li>
<li>Datensätze anlegen, bearbeiten und löschen</li>
<li>serverseitige Durchsetzung von <code>allow_create</code>, <code>allow_update</code> und <code>allow_delete</code></li>
<li>CSRF-Schutz</li>
<li>Select-Felder mit Relationstabellen</li>
<li>Formulartitel, Beschreibung, Beschriftungen und Seitengröße</li>
<li>Tabellenschema und optionale Startdaten</li>
<li>eigene CSS-Datei</li>
</ul>
</div>

<div class="card">
<h2>Installation des Standalone-Pakets</h2>
<ol>
<li><code>[dataformname]_standalone.php</code> auf den Zielserver laden.</li>
<li>Datei im Browser aufrufen.</li>
<li>Datenbankzugang eintragen und <code>INSTALLIEREN</code> bestätigen.</li>
<li>Die erzeugte Anwendung unter <code>[dataformname]/index.php</code> öffnen.</li>
<li>Installationsdatei vom Server löschen.</li>
</ol>
</div>

<div class="card">
<h2>Abgrenzung</h2>
<p>Das easyDidak-Importpaket benötigt den easyDidak-Kern. Das Standalone-Paket benötigt nur PHP, PDO-MySQL und eine erreichbare MariaDB-/MySQL-Datenbank.</p>
</div>
</div>
<?php
$helpItems = [
    [
        'file' => 'TUTORIAL_12_3_DATAFORM_PAKETMANAGER.md',
        'heading' => 'Ziel der Phase',
        'title' => 'Paketmanager',
        'fallback' => 'Der Paketmanager exportiert eine fertige DataForm entweder als easyDidak-Importpaket oder als eigenständige CRUD-Anwendung.',
    ],
    [
        'file' => 'docs/ZENTRALER_PAKETIMPORT_ADMIN.md',
        'heading' => 'Importvorschau',
        'title' => 'Paket importieren',
        'fallback' => 'Laden Sie das Paket zunächst nur zur Prüfung hoch. Erst nach Manifest-, Versions- und Konfliktprüfung wird die Installation freigegeben.',
    ],
    [
        'file' => 'docs/IMPORTVORSCHAU_KONFLIKTPRUEFUNG_INSTALLATIONSPROTOKOLL.md',
        'heading' => 'Konfliktprüfung',
        'title' => 'Konflikte prüfen',
        'fallback' => 'Kontrollieren Sie vorhandene Tabellen, gleichnamige DataForms und blockierende Abweichungen, bevor Sie INSTALLIEREN bestätigen.',
    ],
    [
        'file' => 'docs/ROLLBACK_UND_WIEDERHERSTELLUNG.md',
        'heading' => 'Rollback',
        'title' => 'Installation zurücknehmen',
        'fallback' => 'Für einen Rollback werden die Installations-ID und der bei der Installation ausgegebene Rollback-Schlüssel benötigt. Das Löschen neu angelegter Tabellen ist optional und kann Daten entfernen.',
    ],
    [
        'file' => 'docs/PAKETMANIFEST_UND_VERSIONSPRUEFUNG.md',
        'heading' => 'Paketmanifest',
        'title' => 'Manifest und Prüfsummen',
        'fallback' => 'Das Manifest beschreibt Pakettyp, Versionen, Abhängigkeiten und SHA-256-Prüfsummen. Veränderte oder unpassende Pakete werden vor einer Schemaänderung blockiert.',
    ],
    [
        'file' => 'docs/REKURSIVER_PAKETABHAENGIGKEITSEXPORT.md',
        'heading' => 'Rekursive Abhängigkeiten',
        'title' => 'Abhängigkeiten exportieren',
        'fallback' => 'Die Abhängigkeitstiefe begrenzt, wie viele Relationsebenen verfolgt werden. Höhere Werte können deutlich größere Pakete erzeugen.',
    ],
    [
        'file' => 'docs/STANDALONE_DATAFORM_PAKETE.md',
        'heading' => 'Standalone-Paket',
        'title' => 'Standalone-Anwendung',
        'fallback' => 'Ein Standalone-Paket enthält Installer, Runtime und CSS und kann ohne easyDidak-Kern betrieben werden. Nach der Installation muss die Installationsdatei entfernt werden.',
    ],
    [
        'file' => 'docs/PAKETREGISTER_UND_EXPORTNACHWEIS.md',
        'heading' => 'Exportnachweis',
        'title' => 'Paketregister',
        'fallback' => 'Jeder Export wird mit Zeitpunkt, Dateiname, Größe und Prüfsumme registriert. Der TXT-Nachweis dient der späteren Zuordnung und Kontrolle.',
    ],
];
require dirname(__DIR__) . '/partials/context-help.php';
?>
</div>
</main></body></html>
