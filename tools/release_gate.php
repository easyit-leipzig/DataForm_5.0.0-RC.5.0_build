<?php
declare(strict_types=1);
use EasyDidak\Core\Config;
use EasyDidak\Services\ReleaseGate;
$root=dirname(__DIR__);require $root.'/autoload.php';Config::load($root);
$args=$argv??[];
if(($args[1]??'')==='--approve'){
  $key=preg_replace('/[^a-z_]/','',(string)($args[2]??'')); if($key===''){fwrite(STDERR,"Schlüssel fehlt.\n");exit(2);} $note=trim(implode(' ',array_slice($args,3)))?:'manuell bestätigt';
  $file=$root.'/storage/release-approval.json';$data=is_file($file)?json_decode((string)file_get_contents($file),true):[];if(!is_array($data))$data=[];
  $data['approvals'][$key]=['approved'=>true,'note'=>$note,'approved_at'=>date(DATE_ATOM)];file_put_contents($file,json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)."\n");echo "Bestätigt: $key\n";
}
$report=(new ReleaseGate($root))->evaluate();echo "Release-Gate: {$report['decision']}\n";echo "Bestanden {$report['summary']['bestanden']}, blockiert {$report['summary']['blockiert']}, manuell offen {$report['summary']['manuell_offen']}\n";
foreach($report['checks'] as $c)echo strtoupper($c['status'])." [{$c['group']}] {$c['label']}: {$c['detail']}\n";
foreach($report['manual'] as $c)echo strtoupper($c['status'])." [MANUELL] {$c['key']}: {$c['label']}\n";
exit($report['decision']==='freigabefähig'?0:4);
