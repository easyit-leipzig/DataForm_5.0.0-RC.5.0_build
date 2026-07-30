<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars((defined('BASE_URL') ? BASE_URL : '') . '/assets/css/app.css?v=17', ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
<main class="container">
    <h1>easyDidak</h1>
    <p>Die professionelle Grundinstallation ist aktiv.</p>
    <dl class="release-information">
        <dt>Version</dt><dd><?= htmlspecialchars($version, ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Revision</dt><dd><?= htmlspecialchars($revision, ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Build-Datum</dt><dd><?= htmlspecialchars($buildDate, ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Projektpfad</dt><dd><code><?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?></code></dd>
    </dl>
    <p>
        <a class="button"
           href="<?= htmlspecialchars((defined('BASE_URL') ? BASE_URL : '') . '/admin', ENT_QUOTES, 'UTF-8') ?>">
            Administration öffnen
        </a>
    </p>
<p><a class="button" href="<?= htmlspecialchars((defined('BASE_URL') ? BASE_URL : '') . '/login', ENT_QUOTES, 'UTF-8') ?>">Zur Anmeldung</a></p></main>
</body>
</html>
