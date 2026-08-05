<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use PDO;
use Throwable;

final class BuildApprovalStore
{
    private static function build(): string { return defined('APP_VERSION') ? (string)APP_VERSION : 'unknown'; }
    private static function pdo(): ?PDO { try { return Database::connection(); } catch (Throwable) { return null; } }

    public static function status(): string
    {
        $pdo=self::pdo();
        if ($pdo) try {
            $st=$pdo->prepare('SELECT status FROM build_release_states WHERE build_version=:build LIMIT 1');
            $st->execute(['build'=>self::build()]);
            $v=$st->fetchColumn();
            if (in_array($v,['WORK','DEV','RELEASE'],true)) return (string)$v;
        } catch (Throwable) {}
        $v=Session::get('password_action_sync_build_status','WORK');
        return in_array($v,['WORK','DEV','RELEASE'],true)?(string)$v:'WORK';
    }

    public static function setStatus(string $status, ?int $actorUserId=null): void
    {
        Session::set('password_action_sync_build_status',$status);
        $pdo=self::pdo(); if (!$pdo) return;
        try {
            $sql='INSERT INTO build_release_states(build_version,status,repository_approved,updated_at) VALUES(:build,:status,0,NOW()) ON DUPLICATE KEY UPDATE status=VALUES(status), release_by_user_id=IF(VALUES(status)="RELEASE",:actor,NULL), repository_approved=IF(VALUES(status)="RELEASE",repository_approved,0), repository_approved_by_user_id=IF(VALUES(status)="RELEASE",repository_approved_by_user_id,NULL), updated_at=NOW()';
            $pdo->prepare($sql)->execute(['build'=>self::build(),'status'=>$status,'actor'=>$actorUserId]);
        } catch (Throwable) {}
    }

    public static function history(): array
    {
        $pdo=self::pdo();
        if ($pdo) try {
            $st=$pdo->prepare('SELECT from_status AS `from`,to_status AS `to`,recorded_at,build_version AS build FROM build_status_transitions WHERE build_version=:build ORDER BY id DESC LIMIT 100');
            $st->execute(['build'=>self::build()]);
            return array_reverse($st->fetchAll(PDO::FETCH_ASSOC));
        } catch (Throwable) {}
        $v=Session::get('password_action_sync_build_status_history',[]);
        return is_array($v)?array_values(array_slice($v,-100)):[];
    }

    public static function appendHistory(array $entry): void
    {
        $h=Session::get('password_action_sync_build_status_history',[]); if(!is_array($h))$h=[]; $h[]=$entry; Session::set('password_action_sync_build_status_history',array_slice($h,-100));
        $pdo=self::pdo(); if(!$pdo)return;
        try {$pdo->prepare('INSERT INTO build_status_transitions(build_version,from_status,to_status,recorded_at,details_json) VALUES(:build,:from_status,:to_status,:recorded_at,:details)')->execute(['build'=>self::build(),'from_status'=>$entry['from']??'WORK','to_status'=>$entry['to']??'WORK','recorded_at'=>date('Y-m-d H:i:s',strtotime((string)($entry['recorded_at']??'now'))),'details'=>json_encode($entry,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)]);}catch(Throwable){}
    }

    public static function approval(): array
    {
        $pdo=self::pdo(); if($pdo)try{$st=$pdo->prepare('SELECT decision,reviewer,note,reviewed_by_user_id,recorded_at,build_version AS build FROM build_acceptance_approvals WHERE build_version=:build ORDER BY id DESC LIMIT 1');$st->execute(['build'=>self::build()]);$r=$st->fetch(PDO::FETCH_ASSOC);if(is_array($r))return $r;}catch(Throwable){}
        $v=Session::get('password_action_sync_acceptance_approval',[]); return is_array($v)?$v:[];
    }

    public static function saveApproval(array $record): void
    {
        Session::set('password_action_sync_acceptance_approval',$record); $pdo=self::pdo(); if(!$pdo)return;
        try{$pdo->prepare('INSERT INTO build_acceptance_approvals(build_version,decision,reviewer,note,reviewed_by_user_id,recorded_at) VALUES(:build,:decision,:reviewer,:note,:reviewed_by_user_id,:recorded_at)')->execute(['build'=>self::build(),'decision'=>$record['decision']??'pending','reviewer'=>$record['reviewer']??'','note'=>$record['note']??'','reviewed_by_user_id'=>$record['reviewed_by_user_id']??null,'recorded_at'=>date('Y-m-d H:i:s',strtotime((string)($record['recorded_at']??'now')))]);}catch(Throwable){}
    }

    public static function repositoryApproved(): bool
    {
        $pdo=self::pdo(); if($pdo)try{$st=$pdo->prepare('SELECT repository_approved FROM build_release_states WHERE build_version=:build');$st->execute(['build'=>self::build()]);$v=$st->fetchColumn();if($v!==false)return (bool)$v;}catch(Throwable){}
        return (bool)Session::get('password_action_sync_repository_approved',false);
    }

    public static function setRepositoryApproved(bool $approved, ?int $actorUserId=null): void
    {
        Session::set('password_action_sync_repository_approved',$approved); $pdo=self::pdo(); if(!$pdo)return;
        try{$pdo->prepare('INSERT INTO build_release_states(build_version,status,repository_approved,updated_at) VALUES(:build,:status,:approved,NOW()) ON DUPLICATE KEY UPDATE repository_approved=VALUES(repository_approved),repository_approved_by_user_id=IF(VALUES(repository_approved)=1,:actor,NULL),updated_at=NOW()')->execute(['build'=>self::build(),'status'=>self::status(),'approved'=>$approved?1:0,'actor'=>$actorUserId]);}catch(Throwable){}
    }

    public static function releaseActorUserId(): ?int
    {
        $pdo=self::pdo(); if(!$pdo)return null;
        try{$st=$pdo->prepare('SELECT release_by_user_id FROM build_release_states WHERE build_version=:build');$st->execute(['build'=>self::build()]);$v=$st->fetchColumn();return $v===false||$v===null?null:(int)$v;}catch(Throwable){return null;}
    }

    public static function repositoryApproverUserId(): ?int
    {
        $pdo=self::pdo(); if(!$pdo)return null;
        try{$st=$pdo->prepare('SELECT repository_approved_by_user_id FROM build_release_states WHERE build_version=:build');$st->execute(['build'=>self::build()]);$v=$st->fetchColumn();return $v===false||$v===null?null:(int)$v;}catch(Throwable){return null;}
    }

    public static function saveSnapshot(array $snapshot,string $sha256): void
    {
        $pdo=self::pdo(); if(!$pdo)return;
        try{$pdo->prepare('INSERT INTO build_acceptance_snapshots(build_version,sha256,payload_json,created_at) VALUES(:build,:sha,:payload,NOW())')->execute(['build'=>self::build(),'sha'=>$sha256,'payload'=>json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)]);}catch(Throwable){}
    }
}
