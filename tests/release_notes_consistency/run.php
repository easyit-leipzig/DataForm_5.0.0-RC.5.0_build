<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');
$number = (int)($version['build'] ?? 0);
$padded = str_pad((string)$number, 4, '0', STR_PAD_LEFT);
$notes = "RC_5_BUILD_{$padded}_RELEASE_NOTES.md";
$summary = "TEST_SUMMARY_BUILD_{$padded}.md";
$checks = [];
$add = static function(string $id, bool $ok, string $detail='') use (&$checks): void {
    $checks[] = ['id'=>$id,'status'=>$ok?'PASS':'FAIL','detail'=>$detail];
};
$add('release-notes-present', is_file($root.'/'.$notes), $notes);
$add('test-summary-present', is_file($root.'/'.$summary), $summary);
$notesText = is_file($root.'/'.$notes) ? (string)file_get_contents($root.'/'.$notes) : '';
$summaryText = is_file($root.'/'.$summary) ? (string)file_get_contents($root.'/'.$summary) : '';
$add('release-notes-version', str_contains($notesText, $build), $build);
$add('test-summary-build', str_contains($summaryText, $padded), $padded);
$add('status-work-build', str_contains($notesText, 'WORK'), 'WORK');
$failed = count(array_filter($checks, static fn(array $c): bool => $c['status']==='FAIL'));
$result = [
 'schema'=>'dataform.release-notes-consistency.v1',
 'generated_at'=>gmdate('c'),
 'build'=>$build,
 'release_notes_consistent'=>$failed===0,
 'passed'=>count($checks)-$failed,
 'failed'=>$failed,
 'checks'=>$checks,
];
file_put_contents(__DIR__.'/RESULTS.json', json_encode($result, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL);
$md="# Release-Notes-Konsistenz {$build}\n\n- Konsistent: **".($failed===0?'JA':'NEIN')."**\n- Bestanden: **{$result['passed']}**\n- Fehlgeschlagen: **{$failed}**\n\n| Prüfung | Status | Detail |\n|---|---|---|\n";
foreach($checks as $c){$md.="| {$c['id']} | {$c['status']} | {$c['detail']} |\n";}
file_put_contents(__DIR__.'/RESULTS.md',$md);
echo json_encode($result, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
exit($failed===0?0:1);
