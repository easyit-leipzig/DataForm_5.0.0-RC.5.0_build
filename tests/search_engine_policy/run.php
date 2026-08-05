<?php
declare(strict_types=1);
use EasyDidak\Core\Config;
use EasyDidak\Core\SearchEnginePolicy;
$root=dirname(__DIR__,2); require $root.'/autoload.php'; Config::load($root);
$checks=[]; $add=static function(string $id,bool $ok,string $detail='')use(&$checks):void{$checks[]=['id'=>$id,'ok'=>$ok,'detail'=>$detail];};
$add('admin-noindex',SearchEnginePolicy::headerForPath('/admin/users')==='noindex, nofollow, noarchive, nosnippet');
$add('account-noindex',str_starts_with(SearchEnginePolicy::headerForPath('/account/password'),'noindex'));
$add('login-noindex',str_starts_with(SearchEnginePolicy::headerForPath('/login'),'noindex'));
$add('health-noindex',str_starts_with(SearchEnginePolicy::headerForPath('/health'),'noindex'));
$add('public-index',SearchEnginePolicy::headerForPath('/')==='index, follow');
$index=(string)file_get_contents($root.'/index.php');
$add('policy-before-session',strpos($index,'SearchEnginePolicy::enforce();')<strpos($index,'Session::start();'));
$robots=(string)file_get_contents($root.'/robots.txt');
foreach(['/admin/','/account/','/login','/install/'] as $path){$add('robots-'.trim(str_replace('/','-',$path),'-'),str_contains($robots,'Disallow: '.$path));}
$passed=count(array_filter($checks,fn($c)=>$c['ok']));$total=count($checks);
$result=['build'=>'5.0.0-RC.5.build.0122','generated_at'=>gmdate('c'),'search_engine_policy_valid'=>$passed===$total,'passed'=>$passed,'total'=>$total,'checks'=>$checks];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n");
$lines=['# Suchmaschinenrichtlinie Build 0084','','- Status: **'.($result['search_engine_policy_valid']?'PASS':'FAIL').'**','- Bestanden: **'.$passed.'/'.$total.'**'];file_put_contents(__DIR__.'/RESULTS.md',implode("\n",$lines)."\n");exit($result['search_engine_policy_valid']?0:1);
