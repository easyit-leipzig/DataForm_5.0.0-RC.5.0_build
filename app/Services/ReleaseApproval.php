<?php
declare(strict_types=1);
namespace EasyDidak\Services;
use RuntimeException;
final class ReleaseApproval
{
    private const ALLOWED=['database_acceptance','browser_routes','role_matrix','package_roundtrip','help_frame','https'];
    public function __construct(private readonly string $root){}
    public function all():array{
        $file=$this->file();$data=is_file($file)?json_decode((string)file_get_contents($file),true):[];
        return is_array($data)?$data:[];
    }
    public function approve(string $key,string $note,string $user):void{$this->save($key,true,$note,$user);}
    public function revoke(string $key,string $note,string $user):void{$this->save($key,false,$note,$user);}
    private function save(string $key,bool $approved,string $note,string $user):void{
        if(!in_array($key,self::ALLOWED,true))throw new RuntimeException('Unbekannter Abnahmeschlüssel.');
        $note=trim($note);if(mb_strlen($note)<8)throw new RuntimeException('Bitte geben Sie einen konkreten Nachweis mit mindestens 8 Zeichen an.');
        $data=$this->all();$data['schema_version']=1;$data['updated_at']=date(DATE_ATOM);
        $data['approvals'][$key]=['approved'=>$approved,'note'=>$note,'approved_by'=>$user,'approved_at'=>date(DATE_ATOM)];
        $dir=dirname($this->file());if(!is_dir($dir)&&!mkdir($dir,0750,true)&&!is_dir($dir))throw new RuntimeException('Freigabeverzeichnis konnte nicht angelegt werden.');
        $json=json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if($json===false||file_put_contents($this->file(),$json."\n",LOCK_EX)===false)throw new RuntimeException('Freigabenachweis konnte nicht gespeichert werden.');
    }
    private function file():string{return $this->root.'/storage/release-approval.json';}
}
