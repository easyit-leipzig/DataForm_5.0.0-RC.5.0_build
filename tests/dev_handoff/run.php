<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$gateFile = $root . '/tests/work_completion_gate/RESULTS.json';
$status = [
    'generated_at' => date(DATE_ATOM),
    'build' => '5.0.0-RC.5.build.0122',
    'dev_transition_allowed' => false,
    'reason' => 'WORK-Abschluss-Gate wurde noch nicht erfolgreich ausgeführt.',
    'gate' => null,
];
if (is_file($gateFile)) {
    $gate = json_decode((string)file_get_contents($gateFile), true);
    if (is_array($gate)) {
        $status['gate'] = [
            'work_complete' => (bool)($gate['work_complete'] ?? false),
            'passed' => (int)($gate['passed'] ?? 0),
            'failed' => (int)($gate['failed'] ?? 0),
            'blocked' => (int)($gate['blocked'] ?? 0),
        ];
        $status['dev_transition_allowed'] = $status['gate']['work_complete'];
        $status['reason'] = $status['dev_transition_allowed']
            ? 'Alle verbindlichen WORK-Abnahmen sind bestanden.'
            : 'DEV-Übergang gesperrt: Fehler oder blockierte Zielumgebungsprüfungen bestehen.';
    } else {
        $status['reason'] = 'WORK-Abschlussbericht enthält ungültiges JSON.';
    }
}
file_put_contents(__DIR__ . '/RESULTS.json', json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$md = "# DEV-Übergabestatus RC.5.build.0084\n\n";
$md .= '- Übergang erlaubt: **' . ($status['dev_transition_allowed'] ? 'JA' : 'NEIN') . "**\n";
$md .= '- Begründung: ' . $status['reason'] . "\n";
if (is_array($status['gate'])) {
    $md .= '- Bestanden: **' . $status['gate']['passed'] . "**\n";
    $md .= '- Fehlgeschlagen: **' . $status['gate']['failed'] . "**\n";
    $md .= '- Blockiert: **' . $status['gate']['blocked'] . "**\n";
}
file_put_contents(__DIR__ . '/RESULTS.md', $md);
echo $status['reason'] . "\n";
exit($status['dev_transition_allowed'] ? 0 : 3);
