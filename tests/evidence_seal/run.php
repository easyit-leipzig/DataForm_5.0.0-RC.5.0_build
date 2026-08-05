<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$build = '5.0.0-RC.5.build.0122';
$sources = [
    'tests/database_acceptance/FULL_RESULTS.json',
    'tests/database_acceptance_status/RESULTS.json',
    'tests/target_environment/RESULTS.json',
];
$entries = [];
$checks = [];
foreach ($sources as $relative) {
    $path = $root . '/' . $relative;
    if (!is_file($path)) {
        $checks[] = ['name' => $relative, 'status' => 'BLOCKED', 'detail' => 'Datei fehlt.'];
        continue;
    }
    $raw = file_get_contents($path);
    $json = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($json)) {
        $checks[] = ['name' => $relative, 'status' => 'FAIL', 'detail' => 'Ungültiges JSON.'];
        continue;
    }
    $actualBuild = (string)($json['build'] ?? '');
    $status = $actualBuild === $build ? 'PASS' : 'BLOCKED';
    $checks[] = ['name' => $relative, 'status' => $status, 'detail' => "Build={$actualBuild}"];
    $entries[] = [
        'path' => $relative,
        'sha256' => hash_file('sha256', $path),
        'bytes' => filesize($path),
        'build' => $actualBuild,
    ];
}
usort($entries, static fn(array $a, array $b): int => strcmp($a['path'], $b['path']));
$canonical = json_encode(['build' => $build, 'files' => $entries], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$seal = hash('sha256', (string)$canonical);
$failed = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'FAIL'));
$blocked = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'BLOCKED'));
$verified = $failed === 0 && $blocked === 0 && count($entries) === count($sources);
$result = [
    'created_at' => date(DATE_ATOM),
    'build' => $build,
    'algorithm' => 'SHA-256',
    'evidence_seal' => $seal,
    'evidence_verified' => $verified,
    'failed' => $failed,
    'blocked' => $blocked,
    'files' => $entries,
    'checks' => $checks,
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
file_put_contents(__DIR__ . '/EVIDENCE_SEAL.sha256', $seal . "  evidence-bundle-{$build}\n");
$md = "# Nachweissiegel {$build}\n\n";
$md .= '- Verifiziert: **' . ($verified ? 'JA' : 'NEIN') . "**\n";
$md .= "- Algorithmus: **SHA-256**\n- Siegel: `{$seal}`\n- Fehler: **{$failed}**\n- Blockiert: **{$blocked}**\n\n";
$md .= "| Datei | SHA-256 | Bytes |\n|---|---|---:|\n";
foreach ($entries as $entry) {
    $md .= "| `{$entry['path']}` | `{$entry['sha256']}` | {$entry['bytes']} |\n";
}
file_put_contents(__DIR__ . '/RESULTS.md', $md);
echo "Nachweissiegel: " . ($verified ? 'VERIFIZIERT' : ($failed > 0 ? 'FEHLER' : 'BLOCKIERT')) . " ({$seal})\n";
exit($failed > 0 ? 1 : ($blocked > 0 ? 3 : 0));
