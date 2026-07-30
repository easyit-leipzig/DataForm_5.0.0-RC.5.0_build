<?php
declare(strict_types=1);
return ['key'=>'20260730_2500_phase25_release_gate','description'=>'Registriert Phase 25 Release-Gate','up'=>static function(PDO $pdo):void{$stmt=$pdo->prepare("INSERT INTO app_settings (`key`,`value`) VALUES ('release.phase','25'),('release.gate','pending') ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)");$stmt->execute();}];
