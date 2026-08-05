<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$target=$root.'/.env.target';
if(!is_file($target)){fwrite(STDERR,".env.target fehlt.\n");exit(1);} 
$vars=[];
foreach(file($target, FILE_IGNORE_NEW_LINES)?:[] as $line){
    $line=trim($line); if($line===''||str_starts_with($line,'#')||!str_contains($line,'=')) continue;
    [$k,$v]=explode('=',$line,2); $vars[trim($k)]=trim($v);
}
$prefix=$vars['EASYDIDAK_TEST_PREFIX']??'dataform_rc5_0123_test';
$db=$prefix.'_demo';
$lines=[
'APP_ENV=development','APP_DEBUG=true','APP_URL=http://localhost',
'DB_HOST='.($vars['DB_HOST']??'127.0.0.1'),'DB_PORT='.($vars['DB_PORT']??'3306'),
'DB_DATABASE='.$db,'DB_USERNAME='.($vars['DB_USERNAME']??'root'),'DB_PASSWORD='.($vars['DB_PASSWORD']??''),'DB_CHARSET=utf8mb4',
'APP_ALLOWED_HOSTS=localhost,127.0.0.1','HTTPS_ENFORCE=false','HSTS_ENABLED=false'
];
file_put_contents($root.'/.env', implode(PHP_EOL,$lines).PHP_EOL);
echo "[PASS] Browser-Konfiguration geschrieben: DB_DATABASE={$db}\n";
echo "[INFO] Demo-Login: admin.demo / admin\n";
