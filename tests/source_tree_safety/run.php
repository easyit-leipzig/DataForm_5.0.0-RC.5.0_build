<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');
$symlinks=[]; $special=[]; $control=[]; $long=[]; $emptyRequired=[]; $files=0; $dirs=0;
$requiredDirs=['app','config','database','public','tests'];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
foreach ($it as $f) {
    $path=$f->getPathname();
    $rel=str_replace('\\','/',substr($path,strlen($root)+1));
    if (is_link($path)) { $symlinks[]=$rel; continue; }
    if ($f->isDir()) { $dirs++; continue; }
    if (!$f->isFile()) { $special[]=$rel; continue; }
    $files++;
    if (preg_match('/[\x00-\x1F\x7F]/',$rel)===1) $control[]=$rel;
    if (strlen($rel)>220) $long[]=$rel;
}
foreach ($requiredDirs as $dir) {
    $p=$root.'/'.$dir;
    if (!is_dir($p)) { $emptyRequired[]=$dir.' (fehlt)'; continue; }
    $has=false;
    foreach (new DirectoryIterator($p) as $entry) { if (!$entry->isDot()) { $has=true; break; } }
    if (!$has) $emptyRequired[]=$dir.' (leer)';
}
$checks=[
 ['id'=>'build-bound','ok'=>$build==='5.0.0-RC.5.build.0122','detail'=>$build],
 ['id'=>'no-symlinks','ok'=>$symlinks===[],'detail'=>count($symlinks).' Symlinks'],
 ['id'=>'no-special-files','ok'=>$special===[],'detail'=>count($special).' Spezialdateien'],
 ['id'=>'no-control-chars','ok'=>$control===[],'detail'=>count($control).' problematische Pfade'],
 ['id'=>'windows-path-budget','ok'=>$long===[],'detail'=>count($long).' Pfade > 220 Zeichen'],
 ['id'=>'required-dirs-populated','ok'=>$emptyRequired===[],'detail'=>$emptyRequired===[]?'Pflichtverzeichnisse vorhanden und nicht leer':implode(', ',$emptyRequired)],
 ['id'=>'tree-non-empty','ok'=>$files>100 && $dirs>10,'detail'=>$files.' Dateien, '.$dirs.' Verzeichnisse'],
];
$failed=count(array_filter($checks,static fn($c)=>!$c['ok']));
$out=['schema'=>'dataform.source-tree-safety/v1','build'=>$build,'source_tree_safe'=>$failed===0,'files'=>$files,'directories'=>$dirs,'passed'=>count($checks)-$failed,'failed'=>$failed,'checks'=>$checks,'details'=>['symlinks'=>$symlinks,'special_files'=>$special,'control_character_paths'=>$control,'long_paths'=>$long],'generated_at'=>gmdate('c')];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).PHP_EOL);
$md="# Quellbaum-Sicherheit {$build}\n\n- Status: **".($failed===0?'PASS':'FAIL')."**\n- Dateien: **{$files}**\n- Verzeichnisse: **{$dirs}**\n- Bestanden: **{$out['passed']}/".count($checks)."**\n\n| Prüfung | Status | Detail |\n|---|---|---|\n";
foreach($checks as $c){$md.='| `'.$c['id'].'` | '.($c['ok']?'PASS':'FAIL').' | '.str_replace('|','\\|',(string)$c['detail'])." |\n";}
file_put_contents(__DIR__.'/RESULTS.md',$md);
echo json_encode(['status'=>$failed===0?'passed':'failed','passed'=>$out['passed'],'failed'=>$failed,'files'=>$files,'directories'=>$dirs],JSON_UNESCAPED_SLASHES).PHP_EOL;
exit($failed===0?0:1);
