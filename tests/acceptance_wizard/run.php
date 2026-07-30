<?php
declare(strict_types=1);
$root=dirname(__DIR__,2);$tests=[];$add=static function(string $n,bool $ok)use(&$tests){$tests[]=[$n,$ok];};
$add('Controller vorhanden',is_file($root.'/app/Controllers/AcceptanceWizardController.php'));
$add('Service vorhanden',is_file($root.'/app/Services/ReleaseApproval.php'));
$add('View vorhanden',is_file($root.'/app/Views/admin/acceptance-wizard/index.php'));
$idx=(string)file_get_contents($root.'/index.php');$add('GET-Route registriert',str_contains($idx,"/admin/acceptance-wizard'"));$add('POST-Route registriert',str_contains($idx,"/admin/acceptance-wizard/update'"));
$ctl=(string)file_get_contents($root.'/app/Controllers/AcceptanceWizardController.php');$add('CSRF-Prüfung vorhanden',str_contains($ctl,'verifyCsrf'));$add('Audit-Log vorhanden',str_contains($ctl,"AuditLog::write('release_approval'"));
$v=require $root.'/config/version.php';$add('Final-Master-Phase gesetzt',($v['phase']??0)===27&&($v['version']??'')==='5.0.0-RC.5.0');
$failed=count(array_filter($tests,fn($t)=>!$t[1]));foreach($tests as [$n,$ok])echo ($ok?'BESTANDEN':'FEHLER').": $n\n";$result=['passed'=>count($tests)-$failed,'failed'=>$failed];file_put_contents(__DIR__.'/RESULTS.json',json_encode($result,JSON_PRETTY_PRINT)."\n");exit($failed===0?0:1);
