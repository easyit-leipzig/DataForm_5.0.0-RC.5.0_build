<?php
declare(strict_types=1);
return ['id'=>'20260730_2600_phase26_acceptance_wizard','description'=>'Registriert Phase 26 – geführte Zielumgebungsabnahme.','up'=>static function(\PDO $pdo):void{$stmt=$pdo->prepare("INSERT INTO app_settings (`key`,`value`) VALUES ('release_phase','26'),('release_status','acceptance_wizard') ON DUPLICATE KEY UPDATE value=VALUES(value)");$stmt->execute();},'down'=>static function(\PDO $pdo):void{$pdo->exec("DELETE FROM app_settings WHERE `key` IN ('release_phase','release_status')");}];
