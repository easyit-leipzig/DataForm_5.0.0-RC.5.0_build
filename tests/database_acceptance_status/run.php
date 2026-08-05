<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$currentBuild = (string)($version['version'] ?? 'unknown');
$source = $root . '/tests/database_acceptance/FULL_RESULTS.json';
$expectedBuild = $currentBuild;
$checks = [];
$add = static function (string $name, string $status, string $detail = '') use (&$checks): void {
    $checks[] = ['name' => $name, 'status' => $status, 'detail' => $detail];
};

if (!is_file($source)) {
    $add('Gesamtergebnis vorhanden', 'BLOCKED', 'FULL_RESULTS.json wurde auf der Zielumgebung noch nicht erzeugt.');
    $data = null;
} else {
    $add('Gesamtergebnis vorhanden', 'PASS', $source);
    $raw = file_get_contents($source);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    $add('Gesamtergebnis ist gültiges JSON', is_array($data) ? 'PASS' : 'FAIL');
}

if (is_array($data)) {
    $actualBuild = (string)($data['build'] ?? '');
    $add('Build stimmt überein', $actualBuild === $expectedBuild ? 'PASS' : 'BLOCKED', "Erwartet: {$expectedBuild}; gefunden: {$actualBuild}");

    $executedAt = (string)($data['executed_at'] ?? '');
    $timestamp = $executedAt !== '' ? strtotime($executedAt) : false;
    $age = $timestamp === false ? null : time() - $timestamp;
    $fresh = $age !== null && $age >= -300 && $age <= 86400;
    $add('Ergebnis ist höchstens 24 Stunden alt', $fresh ? 'PASS' : 'BLOCKED', $age === null ? 'Kein gültiger Zeitstempel.' : "Alter: {$age} Sekunden");

    foreach (['passed', 'failed', 'blocked', 'database_acceptance_complete', 'steps'] as $field) {
        $add("Pflichtfeld vorhanden: {$field}", array_key_exists($field, $data) ? 'PASS' : 'FAIL');
    }

    $failed = (int)($data['failed'] ?? -1);
    $blocked = (int)($data['blocked'] ?? -1);
    $complete = ($data['database_acceptance_complete'] ?? false) === true;
    $add('Keine fehlgeschlagenen Datenbanktests', $failed === 0 ? 'PASS' : 'FAIL', "failed={$failed}");
    $add('Keine blockierten Datenbanktests', $blocked === 0 ? 'PASS' : 'BLOCKED', "blocked={$blocked}");
    $add('Datenbankabnahme vollständig', $complete ? 'PASS' : 'BLOCKED');

    $requiredSteps = ['Vorbereitung', 'Datenbank-Preflight', 'Neuinstallation, Upgrade und Rollback'];
    $steps = is_array($data['steps'] ?? null) ? $data['steps'] : [];
    $byName = [];
    foreach ($steps as $step) {
        if (is_array($step)) { $byName[(string)($step['name'] ?? '')] = (string)($step['status'] ?? ''); }
    }
    foreach ($requiredSteps as $name) {
        $status = $byName[$name] ?? '';
        $add("Schritt bestanden: {$name}", $status === 'PASS' ? 'PASS' : ($status === 'FAIL' ? 'FAIL' : 'BLOCKED'), "Status={$status}");
    }
}

$passed = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'PASS'));
$failed = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'FAIL'));
$blocked = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'BLOCKED'));
$accepted = $failed === 0 && $blocked === 0;
$result = [
    'evaluated_at' => date(DATE_ATOM),
    'build' => $expectedBuild,
    'source_file' => 'tests/database_acceptance/FULL_RESULTS.json',
    'source_sha256' => is_file($source) ? hash_file('sha256', $source) : null,
    'status' => $accepted ? 'PASSED' : ($failed > 0 ? 'FAILED' : 'BLOCKED'),
    'database_acceptance_verified' => $accepted,
    'passed' => $passed,
    'failed' => $failed,
    'blocked' => $blocked,
    'checks' => $checks,
];
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$md = "# Auswertung der Datenbankabnahme {$expectedBuild}\n\n";
$md .= "- Status: **{$result['status']}**\n- Verifiziert: **" . ($accepted ? 'JA' : 'NEIN') . "**\n";
$md .= "- Bestanden: **{$passed}**\n- Fehlgeschlagen: **{$failed}**\n- Blockiert: **{$blocked}**\n";
$md .= "- Quell-SHA-256: `" . ($result['source_sha256'] ?? 'nicht vorhanden') . "`\n\n";
$md .= "| Status | Prüfung | Detail |\n|---|---|---|\n";
foreach ($checks as $check) {
    $detail = str_replace(["\r", "\n", '|'], [' ', ' ', '\\|'], $check['detail']);
    $md .= "| {$check['status']} | {$check['name']} | {$detail} |\n";
}
file_put_contents(__DIR__ . '/RESULTS.md', $md);
echo "Datenbankabnahme: {$result['status']} ({$passed} bestanden, {$failed} Fehler, {$blocked} blockiert).\n";
exit($failed > 0 ? 1 : ($blocked > 0 ? 3 : 0));
