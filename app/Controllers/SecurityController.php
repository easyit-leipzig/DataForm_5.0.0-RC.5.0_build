<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\PasswordPolicy;
use EasyDidak\Core\Auth;
use EasyDidak\Core\Config;
use EasyDidak\Core\SecurityPolicy;
use EasyDidak\Core\Database;
use EasyDidak\Core\View;
use EasyDidak\Core\Session;
use EasyDidak\Core\AuditLog;
use PDO;

final class SecurityController
{
    public function index(): void
    {
        if (!$this->isAdmin()) {
            return;
        }

        $pdo = Database::connection();
        $status = trim((string)($_GET['status'] ?? ''));
        $username = trim((string)($_GET['username'] ?? ''));
        $days = max(1, min(90, (int)($_GET['days'] ?? 14)));

        $where = ["action = 'login'", 'created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)'];
        $params = ['days' => $days];
        if (in_array($status, ['success', 'failed'], true)) {
            $where[] = 'status = :status';
            $params['status'] = $status;
        }
        if ($username !== '') {
            $where[] = "(username LIKE :username1 OR JSON_UNQUOTE(JSON_EXTRACT(details_json, '$.username')) LIKE :username2)";
            $params['username1'] = '%' . $username . '%';
            $params['username2'] = '%' . $username . '%';
        }

        $sql = 'SELECT id,user_id,username,role,status,ip_address,user_agent,details_json,created_at FROM audit_logs WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT 500';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($events as &$event) {
            $details = json_decode((string)($event['details_json'] ?? ''), true);
            $event['display_username'] = (string)($event['username'] ?: ($details['username'] ?? 'unbekannt'));
        }
        unset($event);

        $summary = $pdo->query("SELECT
            SUM(action='login' AND status='success' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) AS success_24h,
            SUM(action='login' AND status='failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) AS failed_24h,
            COUNT(DISTINCT CASE WHEN action='login' AND status='failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN ip_address END) AS failed_ips_24h
            FROM audit_logs")->fetch(PDO::FETCH_ASSOC) ?: [];

        $locked = $pdo->query("SELECT id,username,role,active,failed_login_attempts,locked_until,last_failed_login_at,last_login_at FROM users WHERE locked_until > NOW() OR failed_login_attempts > 0 OR active = 0 ORDER BY locked_until DESC, username")->fetchAll(PDO::FETCH_ASSOC);
        $compliance = $pdo->query("SELECT
            SUM(active=1) AS active_users,
            SUM(active=1 AND role='admin') AS active_admins,
            SUM(active=1 AND role='admin' AND COALESCE(totp_enabled,0)=0) AS admins_without_2fa,
            SUM(active=1 AND COALESCE(force_2fa,0)=1 AND COALESCE(totp_enabled,0)=0) AS forced_without_2fa,
            SUM(active=1 AND locked_until>NOW()) AS locked_now,
            SUM(active=1 AND password_expires_at IS NOT NULL AND password_expires_at < NOW()) AS passwords_expired,
            SUM(active=1 AND force_password_change=1) AS password_change_required,
            SUM(active=1 AND password_expires_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 14 DAY)) AS passwords_warning
            FROM users")->fetch(PDO::FETCH_ASSOC) ?: [];
        $passwordUsers = $pdo->query("SELECT id,username,role,security_level,password_changed_at,password_expires_at,force_password_change, CASE WHEN password_expires_at<NOW() THEN 'expired' WHEN force_password_change=1 THEN 'forced' WHEN password_expires_at<=DATE_ADD(NOW(),INTERVAL 14 DAY) THEN 'warning' ELSE 'ok' END AS password_status FROM users WHERE active=1 AND (force_password_change=1 OR password_expires_at<=DATE_ADD(NOW(),INTERVAL 14 DAY)) ORDER BY password_expires_at ASC,username")->fetchAll(PDO::FETCH_ASSOC);
        $trustedDevices = (int)$pdo->query("SELECT COUNT(*) FROM user_trusted_devices WHERE revoked_at IS NULL AND expires_at>NOW()")->fetchColumn();
        $activeSessions = (int)$pdo->query("SELECT COUNT(*) FROM user_sessions WHERE revoked_at IS NULL AND expires_at>NOW()")->fetchColumn();

        View::render('admin/security/index', [
            'title' => 'Sicherheitsübersicht',
            'events' => $events,
            'summary' => $summary,
            'lockedUsers' => $locked,
            'filters' => ['status'=>$status,'username'=>$username,'days'=>$days],
            'maxAttempts' => (int)Config::get('security.max_login_attempts', 5),
            'lockoutMinutes' => (int)ceil(SecurityPolicy::get('login_lockout_seconds') / 60),
            'policy' => SecurityPolicy::all(),
            'compliance' => $compliance,
            'trustedDevices' => $trustedDevices,
            'activeSessions' => $activeSessions,
            'passwordUsers' => $passwordUsers,
        ]);
    }

    public function passwordReport(): void
    {
        if (!$this->isAdmin()) {
            return;
        }

        [$rows, $filters, $summary] = $this->passwordReportData();
        View::render('admin/security/password-report', [
            'title' => 'Passwortablauf-Bericht',
            'rows' => $rows,
            'filters' => $filters,
            'summary' => $summary,
        ]);
    }

    public function passwordReportCsv(): void
    {
        if (!$this->isAdmin()) {
            return;
        }

        [$rows] = $this->passwordReportData();
        $filename = 'dataform-passwortablauf-' . date('Y-m-d_H-i-s') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'wb');
        if ($out === false) {
            http_response_code(500);
            return;
        }
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Benutzer', 'Rolle', 'Sicherheitsstufe', 'Kontostatus', 'Passwortstatus', 'Letzter Passwortwechsel', 'Ablaufdatum', 'Tage bis Ablauf', 'Wechsel erzwungen'], ';');
        foreach ($rows as $row) {
            fputcsv($out, [
                $row['username'],
                $row['role'],
                $row['security_level'],
                (int)$row['active'] === 1 ? 'aktiv' : 'deaktiviert',
                $row['password_status'],
                $row['password_changed_at'] ?? '',
                $row['password_expires_at'] ?? '',
                $row['days_until_expiry'] ?? '',
                (int)$row['force_password_change'] === 1 ? 'ja' : 'nein',
            ], ';');
        }
        fclose($out);
    }


    public function passwordActions(): void
    {
        if (!$this->isAdmin()) {
            return;
        }

        PasswordPolicy::runScheduledSynchronizationIfDue(Database::connection());
        [$rows, $filters, $summary] = $this->passwordActionData();
        View::render('admin/security/password-actions', [
            'title' => 'Passwortmaßnahmen',
            'rows' => $rows,
            'filters' => $filters,
            'summary' => $summary,
            'csrf' => Session::csrfToken(),
            'syncStatus' => PasswordPolicy::synchronizationStatus(Database::connection()),
            'syncRuns' => Database::connection()->query("SELECT r.*,u.username AS performed_by_name FROM password_action_sync_runs r LEFT JOIN users u ON u.id=r.performed_by ORDER BY r.id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC),
            'syncDiagnostics' => PasswordPolicy::synchronizationDiagnostics(Database::connection()),
        ]);
    }

    public function synchronizePasswordActions(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(400);
            View::render('errors/403', ['title'=>'Sicherheitsprüfung fehlgeschlagen','message'=>'Das Formular ist abgelaufen oder ungültig.']);
            return;
        }
        $result = PasswordPolicy::synchronizeExpiredActions(Database::connection(), Auth::id(), 'manual');
        AuditLog::write('password_actions_synchronized','/admin/security/password-actions/synchronize','POST','success',$result);
        Session::set('flash_success', (int)$result['reopened'].' abgelaufene Passwortmaßnahme(n) wurden wieder geöffnet.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions');
        exit;
    }

    public function updatePasswordActionSynchronization(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $enabled = isset($_POST['sync_enabled']);
        $interval = max(5, min(1440, (int)($_POST['sync_interval_minutes'] ?? 60)));
        PasswordPolicy::updateSynchronizationSettings($enabled, $interval);
        AuditLog::write('password_action_sync_settings_updated','/admin/security/password-actions/sync-settings','POST','success',['enabled'=>$enabled,'interval_minutes'=>$interval]);
        Session::set('flash_success','Die automatische Passwortmaßnahmen-Synchronisation wurde gespeichert.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions'); exit;
    }

    public function cleanupPasswordActionSynchronizationRuns(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $retentionDays = max(7, min(3650, (int)($_POST['retention_days'] ?? 90)));
        $deleted = PasswordPolicy::cleanupSynchronizationRuns($retentionDays, Database::connection());
        AuditLog::write('password_action_sync_runs_cleaned','/admin/security/password-actions/sync-cleanup','POST','success',['retention_days'=>$retentionDays,'deleted'=>$deleted]);
        Session::set('flash_success', $deleted.' veraltete Synchronisationsprotokolle wurden entfernt.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions'); exit;
    }

    public function passwordActionsCsv(): void
    {
        if (!$this->isAdmin()) {
            return;
        }

        [$rows] = $this->passwordActionData();
        $filename = 'dataform-passwortmassnahmen-' . date('Y-m-d_H-i-s') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'wb');
        if ($out === false) {
            http_response_code(500);
            return;
        }
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Priorität', 'Maßnahme', 'Benutzer', 'Rolle', 'Sicherheitsstufe', 'Ablaufdatum', 'Tage bis Ablauf', 'Kontostatus'], ';');
        foreach ($rows as $row) {
            fputcsv($out, [
                $row['priority'],
                $row['recommended_action'],
                $row['username'],
                $row['role'],
                $row['security_level'],
                $row['password_expires_at'] ?? '',
                $row['days_until_expiry'] ?? '',
                (int)$row['active'] === 1 ? 'aktiv' : 'deaktiviert',
            ], ';');
        }
        fclose($out);
    }


    public function passwordActionsBulk(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(400);
            View::render('errors/403', ['title'=>'Sicherheitsprüfung fehlgeschlagen','message'=>'Das Formular ist abgelaufen oder ungültig.']);
            return;
        }
        $action=(string)($_POST['bulk_action'] ?? '');
        $note=trim((string)($_POST['note'] ?? ''));
        if (mb_strlen($note)>1000) $note=mb_substr($note,0,1000);
        if (!in_array($action,['force_change','mark_reminded','mark_processed','reset_status'],true)) {
            Session::set('flash_error','Bitte wählen Sie eine gültige Massenaktion.');
            header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions'); exit;
        }
        $ids=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['user_ids'] ?? [])),static fn(int $v):bool=>$v>0)));
        if ($ids===[] || count($ids)>500) {
            Session::set('flash_error',$ids===[]?'Es wurden keine Benutzer ausgewählt.':'Pro Vorgang können höchstens 500 Benutzer bearbeitet werden.');
            header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions'); exit;
        }
        $pdo=Database::connection();
        $marks=implode(',',array_fill(0,count($ids),'?'));
        $stmt=$pdo->prepare("SELECT id,username FROM users WHERE active=1 AND id IN ($marks)"); $stmt->execute($ids);
        $users=$stmt->fetchAll(PDO::FETCH_ASSOC); $validIds=array_map(static fn(array $r):int=>(int)$r['id'],$users);
        if ($validIds===[]) {
            Session::set('flash_error','Es wurden keine aktiven Benutzerkonten gefunden.');
            header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions'); exit;
        }
        $statusMap=['force_change'=>'forced','mark_reminded'=>'reminded','mark_processed'=>'processed','reset_status'=>'open'];
        $status=$statusMap[$action];
        $pdo->beginTransaction();
        try {
            if ($action==='force_change') {
                $m=implode(',',array_fill(0,count($validIds),'?'));
                $pdo->prepare("UPDATE users SET force_password_change=1 WHERE id IN ($m)")->execute($validIds);
            }
            $up=$pdo->prepare("INSERT INTO password_action_status(user_id,status,last_reminded_at,processed_at,note,updated_by,updated_at)
                VALUES(:user_id,:status,IF(:s2='reminded',NOW(),NULL),IF(:s3='processed',NOW(),NULL),:note,:updated_by,NOW())
                ON DUPLICATE KEY UPDATE status=VALUES(status),last_reminded_at=IF(VALUES(status)='reminded',NOW(),last_reminded_at),processed_at=IF(VALUES(status)='processed',NOW(),IF(VALUES(status)='open',NULL,processed_at)),note=VALUES(note),updated_by=VALUES(updated_by),updated_at=NOW()") ;
            $hist=$pdo->prepare("INSERT INTO password_action_history(user_id,action_status,action_type,note,performed_by,created_at) VALUES(:user_id,:status,:action_type,:note,:performed_by,NOW())");
            foreach($validIds as $id) { $up->execute(['user_id'=>$id,'status'=>$status,'s2'=>$status,'s3'=>$status,'note'=>$note!==''?$note:null,'updated_by'=>Auth::id()]); $hist->execute(['user_id'=>$id,'status'=>$status,'action_type'=>$action,'note'=>$note!==''?$note:null,'performed_by'=>Auth::id()]); }
            $pdo->commit();
        } catch (\Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
        AuditLog::write('password_actions_bulk','/admin/security/password-actions/bulk','POST','success',['bulk_action'=>$action,'target_user_ids'=>$validIds,'count'=>count($validIds)]);
        Session::set('flash_success',count($validIds).' Benutzerkonten wurden bearbeitet.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions'); exit;
    }


    public function passwordActionUser(): void
    {
        if (!$this->isAdmin()) return;
        $userId=max(1,(int)($_GET['id'] ?? 0));
        $pdo=Database::connection();
        $stmt=$pdo->prepare("SELECT u.id,u.username,u.role,u.security_level,u.active,u.password_changed_at,u.password_expires_at,u.force_password_change,COALESCE(p.status,'open') AS action_status,p.last_reminded_at,p.processed_at,p.note,p.updated_at,a.username AS updated_by_name FROM users u LEFT JOIN password_action_status p ON p.user_id=u.id LEFT JOIN users a ON a.id=p.updated_by WHERE u.id=:id LIMIT 1");
        $stmt->execute(['id'=>$userId]);
        $user=$stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) { http_response_code(404); View::render('errors/404',['title'=>'Benutzer nicht gefunden']); return; }
        $hist=$pdo->prepare("SELECT h.id,h.action_status,h.action_type,h.note,h.created_at,a.username AS performed_by_name FROM password_action_history h LEFT JOIN users a ON a.id=h.performed_by WHERE h.user_id=:id ORDER BY h.created_at DESC,h.id DESC LIMIT 500");
        $hist->execute(['id'=>$userId]);
        View::render('admin/security/password-action-user',['title'=>'Passwortmaßnahme: '.$user['username'],'user'=>$user,'history'=>$hist->fetchAll(PDO::FETCH_ASSOC),'csrf'=>Session::csrfToken()]);
    }

    public function passwordActionUserUpdate(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); View::render('errors/403',['title'=>'Sicherheitsprüfung fehlgeschlagen','message'=>'Das Formular ist abgelaufen oder ungültig.']); return; }
        $userId=max(1,(int)($_POST['user_id'] ?? 0));
        $status=(string)($_POST['action_status'] ?? 'open');
        $note=trim((string)($_POST['note'] ?? ''));
        if (mb_strlen($note)>1000) $note=mb_substr($note,0,1000);
        if (!in_array($status,['open','reminded','processed','forced'],true)) { Session::set('flash_error','Ungültiger Maßnahmenstatus.'); header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions/user?id='.$userId); exit; }
        $pdo=Database::connection();
        $check=$pdo->prepare('SELECT id,username,active FROM users WHERE id=:id LIMIT 1'); $check->execute(['id'=>$userId]); $target=$check->fetch(PDO::FETCH_ASSOC);
        if (!$target) { http_response_code(404); View::render('errors/404',['title'=>'Benutzer nicht gefunden']); return; }
        $pdo->beginTransaction();
        try {
            if ($status==='forced') $pdo->prepare('UPDATE users SET force_password_change=1 WHERE id=:id')->execute(['id'=>$userId]);
            $up=$pdo->prepare("INSERT INTO password_action_status(user_id,status,last_reminded_at,processed_at,note,updated_by,updated_at) VALUES(:user_id,:status,IF(:s2='reminded',NOW(),NULL),IF(:s3='processed',NOW(),NULL),:note,:updated_by,NOW()) ON DUPLICATE KEY UPDATE status=VALUES(status),last_reminded_at=IF(VALUES(status)='reminded',NOW(),last_reminded_at),processed_at=IF(VALUES(status)='processed',NOW(),IF(VALUES(status)='open',NULL,processed_at)),note=VALUES(note),updated_by=VALUES(updated_by),updated_at=NOW()");
            $up->execute(['user_id'=>$userId,'status'=>$status,'s2'=>$status,'s3'=>$status,'note'=>$note!==''?$note:null,'updated_by'=>Auth::id()]);
            $hist=$pdo->prepare("INSERT INTO password_action_history(user_id,action_status,action_type,note,performed_by,created_at) VALUES(:user_id,:status,'single_update',:note,:performed_by,NOW())");
            $hist->execute(['user_id'=>$userId,'status'=>$status,'note'=>$note!==''?$note:null,'performed_by'=>Auth::id()]);
            $pdo->commit();
        } catch (\Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
        AuditLog::write('password_action_user_update','/admin/security/password-actions/user','POST','success',['target_user_id'=>$userId,'action_status'=>$status]);
        Session::set('flash_success','Passwortmaßnahme für '.$target['username'].' wurde aktualisiert.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions/user?id='.$userId); exit;
    }

    public function passwordActionHistory(): void
    {
        if (!$this->isAdmin()) return;
        $userId=max(0,(int)($_GET['user_id'] ?? 0));
        $params=[]; $where=['1=1'];
        if ($userId>0) { $where[]='h.user_id=:user_id'; $params['user_id']=$userId; }
        $stmt=Database::connection()->prepare("SELECT h.id,h.user_id,u.username,h.action_status,h.action_type,h.note,h.created_at,a.username AS performed_by_name FROM password_action_history h JOIN users u ON u.id=h.user_id LEFT JOIN users a ON a.id=h.performed_by WHERE ".implode(' AND ',$where)." ORDER BY h.created_at DESC,h.id DESC LIMIT 1000");
        $stmt->execute($params);
        View::render('admin/security/password-action-history',['title'=>'Maßnahmenhistorie','rows'=>$stmt->fetchAll(PDO::FETCH_ASSOC),'user_id'=>$userId]);
    }

    private function passwordActionData(): array
    {
        $priority = trim((string)($_GET['priority'] ?? 'all'));
        $role = trim((string)($_GET['role'] ?? ''));
        $level = trim((string)($_GET['security_level'] ?? ''));
        $username = trim((string)($_GET['username'] ?? ''));
        $actionStatus = trim((string)($_GET['action_status'] ?? ''));

        if (!in_array($priority, ['all', 'immediate', 'soon', 'planned', 'missing'], true)) $priority = 'all';
        if (!in_array($role, ['admin', 'editor', 'viewer'], true)) $role = '';
        if (!in_array($level, ['basic', 'standard', 'enhanced', 'critical'], true)) $level = '';
        if (!in_array($actionStatus, ['open','reminded','processed','forced'], true)) $actionStatus = '';

        $prioritySql = "CASE
            WHEN COALESCE(force_password_change,0)=1 OR password_expires_at < NOW() THEN 'immediate'
            WHEN password_expires_at <= DATE_ADD(NOW(), INTERVAL 7 DAY) THEN 'soon'
            WHEN password_expires_at <= DATE_ADD(NOW(), INTERVAL 30 DAY) THEN 'planned'
            WHEN password_expires_at IS NULL THEN 'missing'
            ELSE 'none' END";
        $actionSql = "CASE
            WHEN COALESCE(force_password_change,0)=1 THEN 'Passwortwechsel ist beim nächsten Login zwingend erforderlich'
            WHEN password_expires_at < NOW() THEN 'Benutzer zur sofortigen Passwortänderung auffordern'
            WHEN password_expires_at <= DATE_ADD(NOW(), INTERVAL 7 DAY) THEN 'Benutzer kurzfristig an den Passwortwechsel erinnern'
            WHEN password_expires_at <= DATE_ADD(NOW(), INTERVAL 30 DAY) THEN 'Passwortwechsel einplanen und Benutzer informieren'
            WHEN password_expires_at IS NULL THEN 'Ablaufdatum prüfen und Passwortlebenszyklus initialisieren'
            ELSE 'Keine unmittelbare Maßnahme' END";

        $where = ['active=1', $prioritySql . " <> 'none'"];
        $params = [];
        if ($priority !== 'all') { $where[] = $prioritySql . '=:priority'; $params['priority'] = $priority; }
        if ($role !== '') { $where[] = 'role=:role'; $params['role'] = $role; }
        if ($level !== '') { $where[] = 'security_level=:level'; $params['level'] = $level; }
        if ($username !== '') { $where[] = 'username LIKE :username'; $params['username'] = '%' . $username . '%'; }
        if ($actionStatus !== '') { $where[] = "COALESCE(pas.status,'open')=:action_status"; $params['action_status'] = $actionStatus; }

        $qualifiedWhere=array_map(static function(string $w): string {
            return preg_replace('/\b(active|role|security_level|username|force_password_change|password_expires_at)\b/', 'u.$1', $w) ?? $w;
        }, $where);
        $priorityQualified=str_replace(['force_password_change','password_expires_at'],['u.force_password_change','u.password_expires_at'],$prioritySql);
        $actionQualified=str_replace(['force_password_change','password_expires_at'],['u.force_password_change','u.password_expires_at'],$actionSql);
        $sql = "SELECT u.id,u.username,u.role,u.security_level,u.active,u.password_expires_at,u.force_password_change,
            COALESCE(pas.status,'open') AS action_status,pas.last_reminded_at,pas.processed_at,pas.note,
            {$priorityQualified} AS priority,
            {$actionQualified} AS recommended_action,
            CASE WHEN u.password_expires_at IS NULL THEN NULL ELSE DATEDIFF(u.password_expires_at,NOW()) END AS days_until_expiry
            FROM users u LEFT JOIN password_action_status pas ON pas.user_id=u.id WHERE " . implode(' AND ', $qualifiedWhere) . "
            ORDER BY FIELD({$priorityQualified},'immediate','soon','planned','missing'), u.password_expires_at ASC, u.username ASC
            LIMIT 5000";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $summary = ['total'=>count($rows),'immediate'=>0,'soon'=>0,'planned'=>0,'missing'=>0];
        foreach ($rows as $row) {
            $key=(string)$row['priority'];
            if (isset($summary[$key])) $summary[$key]++;
        }
        return [$rows, ['priority'=>$priority,'role'=>$role,'security_level'=>$level,'username'=>$username,'action_status'=>$actionStatus], $summary];
    }

    private function passwordReportData(): array
    {
        $role = trim((string)($_GET['role'] ?? ''));
        $level = trim((string)($_GET['security_level'] ?? ''));
        $status = trim((string)($_GET['password_status'] ?? ''));
        $username = trim((string)($_GET['username'] ?? ''));
        $account = trim((string)($_GET['account'] ?? 'active'));

        $allowedRoles = ['admin', 'editor', 'viewer'];
        $allowedLevels = ['basic', 'standard', 'enhanced', 'critical'];
        $allowedStatuses = ['expired', 'forced', 'warning', 'ok', 'unset'];
        $allowedAccounts = ['all', 'active', 'inactive'];
        if (!in_array($role, $allowedRoles, true)) $role = '';
        if (!in_array($level, $allowedLevels, true)) $level = '';
        if (!in_array($status, $allowedStatuses, true)) $status = '';
        if (!in_array($account, $allowedAccounts, true)) $account = 'active';

        $warningDays = max(1, min(90, (int)SecurityPolicy::get('password_warning_days')));
        $statusSql = "CASE
            WHEN password_expires_at IS NULL THEN 'unset'
            WHEN password_expires_at < NOW() THEN 'expired'
            WHEN COALESCE(force_password_change,0)=1 THEN 'forced'
            WHEN password_expires_at <= DATE_ADD(NOW(), INTERVAL {$warningDays} DAY) THEN 'warning'
            ELSE 'ok' END";

        $where = ['1=1'];
        $params = [];
        if ($role !== '') { $where[] = 'role=:role'; $params['role'] = $role; }
        if ($level !== '') { $where[] = 'security_level=:level'; $params['level'] = $level; }
        if ($status !== '') { $where[] = $statusSql . '=:password_status'; $params['password_status'] = $status; }
        if ($username !== '') { $where[] = 'username LIKE :username'; $params['username'] = '%' . $username . '%'; }
        if ($account === 'active') $where[] = 'active=1';
        if ($account === 'inactive') $where[] = 'active=0';

        $sql = "SELECT id,username,role,security_level,active,password_changed_at,password_expires_at,force_password_change,
            {$statusSql} AS password_status,
            CASE WHEN password_expires_at IS NULL THEN NULL ELSE DATEDIFF(password_expires_at,NOW()) END AS days_until_expiry
            FROM users WHERE " . implode(' AND ', $where) . "
            ORDER BY FIELD({$statusSql},'expired','forced','warning','unset','ok'), password_expires_at ASC, username ASC
            LIMIT 5000";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $summary = ['total'=>count($rows),'expired'=>0,'forced'=>0,'warning'=>0,'ok'=>0,'unset'=>0];
        foreach ($rows as $row) {
            $key = (string)$row['password_status'];
            if (isset($summary[$key])) $summary[$key]++;
        }

        return [$rows, [
            'role'=>$role,
            'security_level'=>$level,
            'password_status'=>$status,
            'username'=>$username,
            'account'=>$account,
            'warning_days'=>$warningDays,
        ], $summary];
    }

    private function isAdmin(): bool
    {
        if (Auth::role() === 'admin') {
            return true;
        }
        http_response_code(403);
        View::render('errors/403', ['title' => 'Zugriff verweigert', 'message' => 'Nur Administratoren dürfen die Sicherheitsberichte öffnen.']);
        return false;
    }
}
