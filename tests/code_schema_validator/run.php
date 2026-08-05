<?php
declare(strict_types=1);
$root=dirname(__DIR__,2); require_once $root.'/tests/support/load_env.php';
dataformLoadEnvFile($root.'/.env'); dataformLoadEnvFile($root.'/.env.target');
$host=dataformEnv('DB_HOST','EASYDIDAK_TEST_HOST','127.0.0.1'); $port=(int)dataformEnv('DB_PORT','EASYDIDAK_TEST_PORT','3306');
$db=dataformEnv('DB_DATABASE',null,'dataform_rc5_0124_test_demo'); $user=dataformEnv('DB_USERNAME','EASYDIDAK_TEST_USER','root'); $pass=dataformEnv('DB_PASSWORD','EASYDIDAK_TEST_PASSWORD','');
try{$pdo=new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);}
catch(Throwable $e){fwrite(STDERR,"[FAIL] Schema-Validator: {$e->getMessage()}\n");exit(1);}
$required=[
 'users'=>['id','username','password_hash','role','security_level','active','force_2fa','failed_login_attempts','locked_until','last_failed_login_at','password_changed_at','password_expires_at','force_password_change','totp_enabled','totp_secret','last_login_at','created_at','updated_at'],
 'password_history'=>['id','user_id','password_hash','changed_at'],
 'user_backup_codes'=>['id','user_id','code_hash','used_at','created_at'],
 'user_trusted_devices'=>['id','user_id','selector','token_hash','device_label','expires_at','revoked_at'],
 'user_sessions'=>['id','user_id','token_hash','created_at','last_activity_at','expires_at','revoked_at'],
 'password_action_status'=>['user_id','status','last_reminded_at','processed_at','note','updated_by','updated_at'],
 'password_action_history'=>['id','user_id','action_status','action_type','note','performed_by','created_at'],
 'app_settings'=>['id','setting_key','setting_value'], 'audit_logs'=>['id','action','route','status','created_at'],
 'dataform_forms'=>['id','name','table_name'], 'dataform_fields'=>['id','form_id','column_name'], 'dataform_relations'=>['id','name','source_table','target_table']
];
$missing=[]; foreach($required as $table=>$cols){
 $st=$pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");$st->execute([$table]);$have=$st->fetchAll(PDO::FETCH_COLUMN);
 if(!$have){$missing[]="Tabelle fehlt: $table";continue;} foreach(array_diff($cols,$have) as $c)$missing[]="Spalte fehlt: $table.$c";
}
$out=['executed_at'=>date(DATE_ATOM),'database'=>$db,'status'=>$missing?'FAIL':'PASS','missing'=>$missing];
file_put_contents(__DIR__.'/RESULTS.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
if($missing){foreach($missing as $m)fwrite(STDERR,"[FAIL] $m\n");exit(1);} echo "[PASS] Code-/Schema-Validator: alle Browser-Kernobjekte vorhanden.\n";
