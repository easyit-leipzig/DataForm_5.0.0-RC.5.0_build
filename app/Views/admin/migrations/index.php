<?php $base = defined('BASE_URL') ? BASE_URL : ''; ?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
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
<p><a href="<?= $base ?>/admin">← Administration</a></p>
<h1>Schema- und Migrationsmanager</h1>
<p>Migrationen werden versioniert, mit SHA-256-Prüfsummen überwacht und dauerhaft protokolliert.</p>

<?php if ($success): ?><div class="card success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="card error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card">
<h2>Versionsstatus</h2>
<table>
<tr><th>Aktuelle Datenbankversion</th><td><code><?= htmlspecialchars((string)($status['current_version'] ?? 'keine')) ?></code></td></tr>
<tr><th>Neueste verfügbare Migration</th><td><code><?= htmlspecialchars((string)($status['latest_available'] ?? 'keine')) ?></code></td></tr>
<tr><th>Gesamt</th><td><?= (int)$status['counts']['total'] ?></td></tr>
<tr><th>Ausstehend</th><td><?= (int)$status['counts']['pending'] ?></td></tr>
<tr><th>Erfolgreich</th><td><?= (int)$status['counts']['success'] ?></td></tr>
<tr><th>Fehlgeschlagen</th><td><?= (int)$status['counts']['failed'] ?></td></tr>
<tr><th>Nachträglich verändert</th><td><?= (int)$status['counts']['changed'] ?></td></tr>
</table>
</div>

<?php if ($results): ?>
<div class="card">
<h2>Letzter Lauf</h2>
<table><thead><tr><th>Migration</th><th>Status</th><th>Dauer</th><th>Meldung</th></tr></thead><tbody>
<?php foreach ($results as $result): ?>
<tr>
<td><code><?= htmlspecialchars((string)$result['key']) ?></code></td>
<td><?= htmlspecialchars((string)$result['status']) ?></td>
<td><?= isset($result['execution_ms']) ? (int)$result['execution_ms'].' ms' : '–' ?></td>
<td><?= htmlspecialchars((string)$result['message']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
</div>
<?php endif; ?>

<div class="card">
<h2>Verfügbare Migrationen</h2>
<?php if (!$status['items']): ?>
<p>Keine PHP-Migrationen gefunden.</p>
<?php else: ?>
<table>
<thead><tr><th>Version</th><th>Bezeichnung</th><th>Status</th><th>Datei</th><th>Prüfsumme</th></tr></thead>
<tbody>
<?php foreach ($status['items'] as $item): ?>
<tr>
<td><code><?= htmlspecialchars($item['key']) ?></code></td>
<td><strong><?= htmlspecialchars($item['name']) ?></strong><br><small><?= htmlspecialchars($item['description']) ?></small></td>
<td><?= htmlspecialchars($item['state']) ?></td>
<td><code><?= htmlspecialchars($item['file']) ?></code></td>
<td><code title="<?= htmlspecialchars($item['checksum']) ?>"><?= htmlspecialchars(substr($item['checksum'], 0, 12)) ?>…</code></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
</div>

<div class="card">
<h2>Migration ausführen</h2>
<p>Vor der Ausführung ist eine vollständige Datenbanksicherung erforderlich.</p>
<form method="post" action="<?= $base ?>/admin/migrations/run">
<input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
<label>Umfang
<select name="migration_key">
<option value="">Alle ausstehenden Migrationen</option>
<?php foreach ($status['items'] as $item): ?>
<?php if (in_array($item['state'], ['pending','failed'], true)): ?>
<option value="<?= htmlspecialchars($item['key']) ?>"><?= htmlspecialchars($item['key'].' – '.$item['name']) ?></option>
<?php endif; ?>
<?php endforeach; ?>
</select>
</label>
<label>Zur Bestätigung <code>MIGRIEREN</code> eingeben
<input name="confirmation" required autocomplete="off">
</label>
<button type="submit">Migration ausführen</button>
</form>
</div>

<div class="card">
<h2>Migrationshistorie</h2>
<?php if (!$history): ?><p>Noch keine Migration protokolliert.</p><?php else: ?>
<table>
<thead><tr><th>Zeitpunkt</th><th>Version</th><th>Status</th><th>Batch</th><th>Dauer</th><th>Fehler</th></tr></thead>
<tbody>
<?php foreach ($history as $row): ?>
<tr>
<td><?= htmlspecialchars((string)$row['executed_at']) ?></td>
<td><code><?= htmlspecialchars((string)$row['migration_key']) ?></code></td>
<td><?= htmlspecialchars((string)$row['status']) ?></td>
<td><?= (int)$row['batch_no'] ?></td>
<td><?= (int)$row['execution_ms'] ?> ms</td>
<td><?= htmlspecialchars((string)($row['error_message'] ?? '')) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
</div>
</div><?php $helpItems = [
['title'=>'Versionsstatus','file'=>'docs/SCHEMA_UND_MIGRATIONSMANAGER.md','heading'=>'Versionsstatus','fallback'=>'Zeigt den aktuellen Stand der Datenbank und ausstehende oder veränderte Migrationen.'],
['title'=>'Migration ausführen','file'=>'docs/SCHEMA_UND_MIGRATIONSMANAGER.md','heading'=>'Migration ausführen','fallback'=>'Vor jeder Migration muss eine vollständige Datenbanksicherung vorliegen.'],
['title'=>'Migrationshistorie','file'=>'docs/MIGRATIONSTEST_PHASE_10_BIS_12_3.md','heading'=>'Migrationshistorie','fallback'=>'Die Historie dokumentiert Status, Zeitpunkt, Laufzeit und mögliche Fehlermeldungen.']
]; require dirname(__DIR__) . '/../partials/context-help.php'; ?></div></main></body></html>
