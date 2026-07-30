<!doctype html>
<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= htmlspecialchars($title ?? 'Interner Fehler') ?></title>
<style>body{font-family:system-ui,sans-serif;background:#f5f6f8;margin:0;padding:2rem}.box{max-width:760px;margin:8vh auto;background:#fff;border:1px solid #d9dee5;border-radius:12px;padding:2rem}code,pre{white-space:pre-wrap;overflow-wrap:anywhere}</style></head>
<body><main class="box"><h1><?= htmlspecialchars($title ?? 'Interner Fehler') ?></h1><p><?= htmlspecialchars($message ?? 'Die Anfrage konnte nicht verarbeitet werden.') ?></p>
<?php if (!empty($debug) && isset($exception)): ?><details><summary>Debug-Informationen</summary><pre><?= htmlspecialchars($exception::class . ': ' . $exception->getMessage() . "\n" . $exception->getTraceAsString()) ?></pre></details><?php endif; ?>
<p><a href="<?= defined('BASE_URL') ? htmlspecialchars(BASE_URL . '/') : './' ?>">Zur Startseite</a></p></main></body></html>
