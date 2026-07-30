<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$index = file_get_contents($root . '/index.php') ?: '';
preg_match_all('/\$router->(get|post)\(\s*[\'\"]([^\'\"]+)[\'\"]/', $index, $routeMatches, PREG_SET_ORDER);
$routes = [];
foreach ($routeMatches as $match) {
    $routes[strtoupper($match[1]) . ' ' . $match[2]] = true;
}

$references = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/app/Views', FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
        continue;
    }
    $content = file_get_contents($file->getPathname()) ?: '';
    preg_match_all('~(?:href|action)\s*=\s*["\'][^"\']*(/admin/[a-z0-9_./-]+)~i', $content, $matches);
    foreach ($matches[1] ?? [] as $path) {
        $references[$path][] = str_replace($root . '/', '', $file->getPathname());
    }
}

$missing = [];
foreach ($references as $path => $files) {
    if (!isset($routes['GET ' . $path]) && !isset($routes['POST ' . $path])) {
        $missing[$path] = array_values(array_unique($files));
    }
}

$result = [
    'generated_at' => date(DATE_ATOM),
    'registered_routes' => count($routes),
    'referenced_admin_paths' => count($references),
    'missing_paths' => $missing,
    'status' => $missing === [] ? 'passed' : 'review',
];
file_put_contents($root . '/storage/route_audit.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($missing === [] ? 0 : 1);
