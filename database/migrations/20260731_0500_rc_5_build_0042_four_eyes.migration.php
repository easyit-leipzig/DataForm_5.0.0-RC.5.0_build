<?php
declare(strict_types=1);
return [
 'key'=>'20260731_0500_rc_5_build_0042_four_eyes',
 'description'=>'Ergänzt Benutzerbindung und Vier-Augen-Prinzip für Abnahme, RELEASE und Repository-Freigabe',
 'up'=>static function(PDO $pdo):void{
  foreach ([
   "ALTER TABLE build_acceptance_approvals ADD COLUMN reviewed_by_user_id BIGINT UNSIGNED NULL AFTER note, ADD INDEX idx_build_reviewer(build_version,reviewed_by_user_id)",
   "ALTER TABLE build_release_states ADD COLUMN release_by_user_id BIGINT UNSIGNED NULL AFTER status, ADD COLUMN repository_approved_by_user_id BIGINT UNSIGNED NULL AFTER repository_approved"
  ] as $sql) { try { $pdo->exec($sql); } catch (Throwable) {} }
  $pdo->exec("INSERT INTO build_release_states(build_version,status,repository_approved) VALUES ('5.0.0-RC.5.build.0042','WORK',0) ON DUPLICATE KEY UPDATE build_version=VALUES(build_version)");
 }
];
