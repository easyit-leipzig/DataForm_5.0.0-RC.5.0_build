<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$version = require $root . '/config/version.php';
$build = (string)($version['version'] ?? '');
$required = [
 'config/version.php','BUILD_STATUS.md','INSTALLATION.md','UPGRADE.md','ROLLBACK.md',
 'tests/package_integrity/PACKAGE_REPORT.json','tests/reproducible_build/BUILD_FINGERPRINT.json',
 'tests/build_metadata/RESULTS.json','tests/distribution_artifact/RESULTS.json',
 'tests/work_completion_gate/run.php'
];
$checks=[];$inventory=[];
foreach($required as $rel){$p=$root.'/'.$rel;$ok=is_file($p);$checks[]=['name'=>$rel,'status'=>$ok?'PASS':'FAIL'];if($ok){$inventory[$rel]=['bytes'=>filesize($p),'sha256'=>hash_file('sha256',$p)];}}
$failed=count(array_filter($checks,fn($c)=>$c['status']==='FAIL'));
$result=['schema'=>'dataform.release-inventory.v1','generated_at'=>gmdate('c'),'build'=>$build,'inventory_complete'=>$failed===0,'passed'=>count($checks)-$failed,'failed'=>$failed,'inventory_sha256'=>hash('sha256',json_encode($inventory,JSON_UNESCAPED_SLASHES)),'checks'=>$checks,'inventory'=>$inventory];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL);
$md="# Release-Inventar {$build}\n\n- Vollständig: **".($result['inventory_complete']?'JA':'NEIN')."**\n- Bestanden: **{$result['passed']}**\n- Fehlgeschlagen: **{$failed}**\n- Inventar-SHA-256: `{$result['inventory_sha256']}`\n";
file_put_contents(__DIR__.'/RESULTS.md',$md);
echo json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
exit($failed===0?0:1);
