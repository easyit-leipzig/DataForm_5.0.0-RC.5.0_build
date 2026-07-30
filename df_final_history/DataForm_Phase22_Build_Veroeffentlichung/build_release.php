<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$version = require $root . '/config/version.php';
$releaseName = 'DataForm_' . str_replace(['.', '-'], ['.', '-'], (string)$version['version']);
$outBase = $root . '/dist';
$stage = $outBase . '/' . $releaseName;
$zipPath = $outBase . '/' . $releaseName . '.zip';

if (!class_exists(ZipArchive::class)) {
    fwrite(STDERR, "ZipArchive fehlt. Aktivieren Sie ext-zip in PHP.\n");
    exit(2);
}

$exclude = [
    '#^\.git(?:/|$)#', '#^\.env$#', '#^dist(?:/|$)#', '#\.zip$#i', '#\.log$#i',
    '#^(?:\.idea|\.vscode)(?:/|$)#', '#^(?:\.DS_Store|Thumbs\.db)$#',
    '#^storage/(?:cache|logs|sessions|package-imports)/(?!\.gitkeep$)#',
    '#^uploads/(?!\.gitkeep$)#', '#^tests/.*/(?:results|RESULTS)\.json$#',
];

$remove = static function (string $path) use (&$remove): void {
    if (!file_exists($path) && !is_link($path)) return;
    if (is_dir($path) && !is_link($path)) {
        foreach (new FilesystemIterator($path) as $item) $remove($item->getPathname());
        rmdir($path);
    } else unlink($path);
};
$remove($stage);
@mkdir($stage, 0755, true);
@mkdir($outBase, 0755, true);

$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    if (!$file->isFile()) continue;
    $abs = $file->getPathname();
    $rel = str_replace('\\', '/', substr($abs, strlen($root) + 1));
    $skip = false;
    foreach ($exclude as $pattern) if (preg_match($pattern, $rel)) { $skip = true; break; }
    if ($skip) continue;
    $dest = $stage . '/' . $rel;
    @mkdir(dirname($dest), 0755, true);
    if (!copy($abs, $dest)) throw new RuntimeException('Kopieren fehlgeschlagen: ' . $rel);
    $files[$rel] = ['sha256' => hash_file('sha256', $dest), 'bytes' => filesize($dest)];
}
ksort($files);
$manifest = [
    'product' => $version['product'], 'version' => $version['version'],
    'build_date' => $version['build_date'], 'generated_at' => gmdate(DATE_ATOM),
    'file_count' => count($files), 'files' => $files,
];
file_put_contents($stage . '/RELEASE_MANIFEST.json', json_encode($manifest, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) . "\n");

@unlink($zipPath);
$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE|ZipArchive::OVERWRITE) !== true) throw new RuntimeException('ZIP konnte nicht erzeugt werden.');
$stageIt = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($stage, FilesystemIterator::SKIP_DOTS));
foreach ($stageIt as $file) {
    $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($stage) + 1));
    $zip->addFile($file->getPathname(), $releaseName . '/' . $rel);
    if (method_exists($zip, 'setMtimeName')) $zip->setMtimeName($releaseName . '/' . $rel, strtotime((string)$version['build_date'] . ' 00:00:00 UTC'));
}
$zip->close();
$sha = hash_file('sha256', $zipPath);
file_put_contents($outBase . '/SHA256SUMS.txt', $sha . '  ' . basename($zipPath) . "\n");
echo "Build: $zipPath\nSHA-256: $sha\nDateien: " . count($files) . "\n";
