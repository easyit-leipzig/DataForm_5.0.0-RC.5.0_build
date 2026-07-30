<?php
declare(strict_types=1);

namespace EasyDidak\Services;

final class ReleaseGate
{
    public function __construct(private readonly string $root) {}

    /** @return array{decision:string,summary:array<string,int>,checks:list<array<string,string>>,manual:list<array<string,string>>} */
    public function evaluate(): array
    {
        $checks=[]; $manual=[];
        $add=function(string $group,string $label,bool $ok,string $detail)use(&$checks):void{$checks[]=['group'=>$group,'label'=>$label,'status'=>$ok?'bestanden':'blockiert','detail'=>$detail];};
        $jsonChecks=[
            'Phase 18 Sicherheitsfundament'=>['tests/security/phase18_static_test.php',null],
            'Phase 20 Paketsicherheit'=>['tests/package_security/RESULTS.json','failed'],
            'Phase 21 RC-Prüfung'=>['tests/rc_acceptance/RESULTS.json','failed'],
            'Phase 22 Release-Build'=>['tests/release_build/RESULTS.json','failed'],
            'Phase 24 Laufzeitkompatibilität'=>['tests/runtime_compatibility/RESULTS.json','failed'],
        ];
        foreach($jsonChecks as $label=>[$file,$failedKey]){
            $path=$this->root.'/'.$file;
            if($failedKey===null){$add('Automatik',$label,is_file($path),'Testskript vorhanden: '.$file);continue;}
            $data=is_file($path)?json_decode((string)file_get_contents($path),true):null;
            $ok=is_array($data)&&((int)($data[$failedKey]??-1)===0);
            $add('Automatik',$label,$ok,$ok?'0 Fehler':($data===null?'Ergebnis fehlt':'Fehler: '.(int)($data[$failedKey]??-1)));
        }
        foreach(['CHANGELOG.md','SECURITY.md','UPGRADE.md','SUPPORT_MATRIX.md','KNOWN_ISSUES.md','FINAL_RELEASE_APPROVAL.md','RELEASE_NOTES_RC_5_0.md'] as $doc){$add('Dokumentation',$doc,is_file($this->root.'/'.$doc),is_file($this->root.'/'.$doc)?'vorhanden':'fehlt');}
        foreach(['.env','.git'] as $forbidden){$add('Build-Hygiene',$forbidden,!file_exists($this->root.'/'.$forbidden),!file_exists($this->root.'/'.$forbidden)?'nicht im Projektstand':'muss aus dem Release ausgeschlossen werden');}
        $approval=$this->loadApproval();
        $manualItems=[
            'database_acceptance'=>'MariaDB: Clean, Demo, Upgrade und Rollback',
            'browser_routes'=>'Browserprüfung aller registrierten Routen',
            'role_matrix'=>'Rollenprüfung admin/editor/viewer',
            'package_roundtrip'=>'Export–Import–Rollback-Rundlauf',
            'help_frame'=>'Visuelle Prüfung des mitscrollenden Hilfeframes',
            'https'=>'HTTPS, HSTS und Secure-Cookie',
        ];
        foreach($manualItems as $key=>$label){$ok=(bool)($approval['approvals'][$key]['approved']??false);$manual[]=['key'=>$key,'label'=>$label,'status'=>$ok?'bestanden':'offen','detail'=>$ok?(string)($approval['approvals'][$key]['note']??'bestätigt'):'muss in der Zielumgebung bestätigt werden'];}
        $blocked=count(array_filter($checks,fn($c)=>$c['status']!=='bestanden'));
        $open=count(array_filter($manual,fn($c)=>$c['status']!=='bestanden'));
        return ['decision'=>($blocked===0&&$open===0)?'freigabefähig':'nicht freigabefähig','summary'=>['bestanden'=>count($checks)-$blocked,'blockiert'=>$blocked,'manuell_offen'=>$open],'checks'=>$checks,'manual'=>$manual];
    }

    /** @return array<string,mixed> */
    private function loadApproval(): array
    {
        $file=$this->root.'/storage/release-approval.json';
        $data=is_file($file)?json_decode((string)file_get_contents($file),true):[];
        return is_array($data)?$data:[];
    }
}
