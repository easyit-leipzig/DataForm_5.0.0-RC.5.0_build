<?php
declare(strict_types=1);
use EasyDidak\Core\Config;
use EasyDidak\Core\RequestHeaderPolicy;
$root=dirname(__DIR__,2); require $root.'/autoload.php'; Config::load($root);
$checks=[]; $add=static function(string $id,bool $ok,string $detail='')use(&$checks):void{$checks[]=['id'=>$id,'ok'=>$ok,'detail'=>$detail];};
$ok=['HTTP_HOST'=>'localhost','HTTP_ACCEPT'=>'text/html','CONTENT_TYPE'=>'application/json'];
$add('normal-valid',RequestHeaderPolicy::inspect($ok)['valid']);
$add('control-rejected',!RequestHeaderPolicy::inspect(['HTTP_X_TEST'=>"a\nb"])['valid']);
$add('non-scalar-rejected',!RequestHeaderPolicy::inspect(['HTTP_X_TEST'=>['x']])['valid']);
$many=[]; for($i=0;$i<RequestHeaderPolicy::maxCount()+1;$i++){$many['HTTP_X_'.$i]='x';}
$add('count-limit',RequestHeaderPolicy::inspect($many)['reason']==='too-many-headers');
$add('value-limit',RequestHeaderPolicy::inspect(['HTTP_X_TEST'=>str_repeat('a',RequestHeaderPolicy::maxValueLength()+1)])['reason']==='header-value-too-long');
$large=[]; for($i=0;$i<20;$i++){$large['HTTP_X_LARGE_'.$i]=str_repeat('b',min(4096,RequestHeaderPolicy::maxValueLength()));}
$add('total-size-limit',!RequestHeaderPolicy::inspect($large)['valid']);
$add('count-bounded',RequestHeaderPolicy::maxCount()>=16 && RequestHeaderPolicy::maxCount()<=256);
$add('total-bounded',RequestHeaderPolicy::maxTotalBytes()>=4096 && RequestHeaderPolicy::maxTotalBytes()<=131072);
$index=(string)file_get_contents($root.'/index.php');
$add('after-query',strpos($index,'RequestQueryPolicy::enforce();')<strpos($index,'RequestHeaderPolicy::enforce();'));
$add('before-host',strpos($index,'RequestHeaderPolicy::enforce();')<strpos($index,'HostHeaderPolicy::enforce();'));
$add('before-session',strpos($index,'RequestHeaderPolicy::enforce();')<strpos($index,'Session::start();'));
$passed=count(array_filter($checks,fn($c)=>$c['ok']));$total=count($checks);
$result=['schema'=>'dataform-request-header-policy/v1','build'=>'5.0.0-RC.5.build.0122','request_header_policy_valid'=>$passed===$total,'passed'=>$passed,'total'=>$total,'checks'=>$checks,'generated_at'=>gmdate('c')];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n");
file_put_contents(__DIR__.'/RESULTS.md',"# Request-Header-Richtlinie Build 0093\n\n- Status: **".($result['request_header_policy_valid']?'PASS':'FAIL')."**\n- Bestanden: **{$passed}/{$total}**\n");
exit($result['request_header_policy_valid']?0:1);
