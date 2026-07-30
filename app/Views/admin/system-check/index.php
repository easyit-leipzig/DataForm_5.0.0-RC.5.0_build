<?php $base = defined('BASE_URL') ? BASE_URL : ''; ?>
<!doctype html>
<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
<link rel="stylesheet" href="<?= htmlspecialchars($base . '/assets/css/app.css?v=23', ENT_QUOTES, 'UTF-8') ?>">
<style>
.diag-summary{display:flex;gap:12px;flex-wrap:wrap}.diag-summary strong{font-size:1.25rem}.diag-code{font-family:monospace;word-break:break-all}.status-badge--warning{background:#fff3cd;color:#664d03}.diag-solution{max-width:38rem}
</style></head><body>
<main class="container container-wide"><div class="page-with-help"><div class="page-with-help__content">
<header class="page-header"><h1>Systemdiagnose und RC-Bereitschaft</h1><p class="page-intro">DataForm <?= htmlspecialchars($version, ENT_QUOTES, 'UTF-8') ?></p></header>
<section class="card"><h2>Aktive PHP-Umgebung</h2><p><strong>SAPI:</strong> <?= htmlspecialchars($sapi, ENT_QUOTES, 'UTF-8') ?><br><strong>Geladene php.ini:</strong> <span class="diag-code"><?= htmlspecialchars($phpIni, ENT_QUOTES, 'UTF-8') ?></span></p></section>
<section class="card"><h2>Laufzeit- und Webserverprofil</h2>
<div class="table-scroll"><table><tbody>
<tr><th>Webserver</th><td><?= htmlspecialchars((string)$runtimeProfile['webserver']['software']) ?></td></tr>
<tr><th>Apache erkannt</th><td><?= $runtimeProfile['webserver']['apache_detected'] ? 'ja' : 'nein/CLI' ?></td></tr>
<tr><th>mod_rewrite</th><td><?= $runtimeProfile['webserver']['mod_rewrite'] === null ? 'nicht ermittelbar' : ($runtimeProfile['webserver']['mod_rewrite'] ? 'aktiv' : 'nicht aktiv') ?></td></tr>
<tr><th>HTTPS</th><td><?= $runtimeProfile['webserver']['https'] ? 'aktiv' : 'nicht erkannt' ?></td></tr>
<tr><th>PHP-Architektur</th><td><?= (int)$runtimeProfile['php']['architecture'] ?> Bit</td></tr>
<tr><th>Sessionpfad</th><td class="diag-code"><?= htmlspecialchars((string)($runtimeProfile['session']['save_path'] ?: 'PHP-Standard')) ?></td></tr>
<tr><th>Sessionpfad beschreibbar</th><td><?= $runtimeProfile['session']['save_path_writable'] ? 'ja' : 'nein' ?></td></tr>
<tr><th>Health-Endpunkt</th><td><a href="<?= htmlspecialchars($base . '/health') ?>" target="_blank" rel="noopener"><?= htmlspecialchars($base . '/health') ?></a></td></tr>
</tbody></table></div>
</section>
<section class="card"><h2>Systemvoraussetzungen</h2><div class="diag-summary"><span><strong><?= (int)$systemReport['summary']['bestanden'] ?></strong> bestanden</span><span><strong><?= (int)$systemReport['summary']['warnungen'] ?></strong> Warnungen</span><span><strong><?= (int)$systemReport['summary']['fehler'] ?></strong> Fehler</span></div>
<div class="table-scroll"><table><thead><tr><th>Bereich</th><th>Prüfung</th><th>Status</th><th>Ist-Zustand</th><th>Lösung</th></tr></thead><tbody>
<?php foreach ($systemReport['checks'] as $check): $class=$check['status']==='bestanden'?'status-badge--success':($check['status']==='warnung'?'status-badge--warning':'status-badge--error'); ?>
<tr><td><?=htmlspecialchars((string)$check['area'])?></td><td><?=htmlspecialchars((string)$check['label'])?></td><td><span class="status-badge <?=$class?>"><?=htmlspecialchars((string)$check['status'])?></span></td><td><?=htmlspecialchars((string)$check['actual'])?></td><td class="diag-solution"><?=htmlspecialchars((string)$check['solution'])?></td></tr>
<?php endforeach; ?></tbody></table></div></section>
<section class="card"><h2>Releaseprüfung</h2><p><strong>Bestanden:</strong> <?= (int)$releaseReport['summary']['bestanden'] ?> &nbsp; <strong>Offen:</strong> <?= (int)$releaseReport['summary']['offen'] ?></p>
<div class="table-scroll"><table><thead><tr><th>Bereich</th><th>Prüfung</th><th>Status</th><th>Ergebnis</th></tr></thead><tbody>
<?php foreach ($releaseReport['checks'] as $check): ?><tr><td><?=htmlspecialchars($check['area'])?></td><td><?=htmlspecialchars($check['label'])?></td><td><span class="status-badge <?= $check['status']==='bestanden'?'status-badge--success':'status-badge--error' ?>"><?=htmlspecialchars($check['status'])?></span></td><td><?=htmlspecialchars($check['detail'])?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<nav class="footer-nav"><a href="<?=htmlspecialchars($base.'/admin')?>">Administration</a></nav>
</div><?php require dirname(__DIR__) . '/partials/context-help.php'; ?></div></main></body></html>
