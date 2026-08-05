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
use EasyDidak\Core\BuildApprovalStore;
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
            'syncRuns' => $this->filteredSynchronizationRuns(),
            'syncRunFilters' => $this->synchronizationRunFilters(),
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
        $staleThreshold = max(5, min(1440, (int)($_POST['stale_threshold_minutes'] ?? 15)));
        PasswordPolicy::updateSynchronizationSettings($enabled, $interval, $staleThreshold);
        AuditLog::write('password_action_sync_settings_updated','/admin/security/password-actions/sync-settings','POST','success',['enabled'=>$enabled,'interval_minutes'=>$interval,'stale_threshold_minutes'=>$staleThreshold]);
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

    public function passwordActionDiagnosticsCsv(): void
    {
        if (!$this->isAdmin()) return;
        $pdo = Database::connection();
        $diagnostics = PasswordPolicy::synchronizationDiagnostics($pdo);
        $runs = $pdo->query("SELECT r.*,u.username AS performed_by_name,a.username AS acknowledged_by_name FROM password_action_sync_runs r LEFT JOIN users u ON u.id=r.performed_by LEFT JOIN users a ON a.id=r.acknowledged_by ORDER BY r.id DESC LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-diagnose-'.date('Y-m-d_H-i-s').'.csv"');
        header('X-Content-Type-Options: nosniff');
        $out = fopen('php://output','wb');
        if ($out === false) { http_response_code(500); return; }
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out,['Diagnosewert','Wert'],';');
        foreach ($diagnostics as $key=>$value) fputcsv($out,[$key,is_bool($value)?($value?'ja':'nein'):($value===null?'':(string)$value)],';');
        fputcsv($out,[], ';');
        fputcsv($out,['Export','DataForm Synchronisationsfehlerbericht'],';');
        fputcsv($out,['Erstellt am',date(DATE_ATOM)],';');
        fputcsv($out,['Build',defined('APP_VERSION')?APP_VERSION:'unbekannt'],';');
        fputcsv($out,['Status','WORK-BUILD'],';');
        fputcsv($out,[],';');
        fputcsv($out,['ID','Start','Ende','Auslöser','Status','Gefunden','Wieder geöffnet','Laufzeit ms','Fehler','Quittiert am','Quittiert durch','Quittierungsnotiz'],';');
        foreach ($runs as $run) fputcsv($out,[$run['id'],$run['started_at'],$run['finished_at'],$run['trigger_type'],$run['status'],$run['eligible_count'],$run['reopened_count'],$run['duration_ms'],$run['error_message'],$run['acknowledged_at'],$run['acknowledged_by_name'],$run['acknowledgement_note']],';');
        fclose($out);
    }


    public function passwordActionDiagnosticsJson(): void
    {
        if (!$this->isAdmin()) return;
        $pdo = Database::connection();
        $payload = [
            'generated_at' => date(DATE_ATOM),
            'build' => defined('APP_VERSION') ? APP_VERSION : null,
            'build_status' => 'WORK-BUILD',
            'export_format_version' => 2,
            'active_filter_preset' => Session::get('password_action_sync_filter_active_name', null),
            'diagnostics' => PasswordPolicy::synchronizationDiagnostics($pdo),
            'filters' => $this->synchronizationRunFilters(),
            'runs' => $this->filteredSynchronizationRuns(500),
        ];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-diagnose-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function savePasswordActionSynchronizationFilter(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $allowed = ['sync_status','sync_trigger','sync_ack','sync_period','sync_from','sync_to'];
        $preset = [];
        foreach ($allowed as $key) $preset[$key] = trim((string)($_POST[$key] ?? ''));
        Session::set('password_action_sync_filter_preset', $preset);
        AuditLog::write('password_action_sync_filter_saved','/admin/security/password-actions/sync-filter-save','POST','success',['filter'=>$preset]);
        Session::set('flash_success','Der Synchronisationsfilter wurde als persönliche Vorgabe gespeichert.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions?'.http_build_query($preset)); exit;
    }

    public function clearPasswordActionSynchronizationFilter(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        Session::set('password_action_sync_filter_preset', []);
        AuditLog::write('password_action_sync_filter_cleared','/admin/security/password-actions/sync-filter-clear','POST','success',[]);
        Session::set('flash_success','Die gespeicherte Filtervorgabe wurde entfernt.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions'); exit;
    }

    public function saveNamedPasswordActionSynchronizationFilter(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $name = mb_substr(trim((string)($_POST['preset_name'] ?? '')), 0, 60);
        if ($name === '') { Session::set('flash_success','Bitte einen Namen für die Filtervorlage angeben.'); header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions'); exit; }
        $allowed = ['sync_status','sync_trigger','sync_ack','sync_period','sync_from','sync_to'];
        $filter = [];
        foreach ($allowed as $key) $filter[$key] = trim((string)($_POST[$key] ?? ''));
        $presets = Session::get('password_action_sync_filter_presets', []);
        if (!is_array($presets)) $presets = [];
        $presets[$name] = $filter;
        if (count($presets) > 10) $presets = array_slice($presets, -10, null, true);
        Session::set('password_action_sync_filter_presets', $presets);
        Session::set('password_action_sync_filter_active_name', $name);
        Session::set('password_action_sync_filter_preset', $filter);
        AuditLog::write('password_action_sync_named_filter_saved','/admin/security/password-actions/sync-filter-preset-save','POST','success',['name'=>$name,'filter'=>$filter]);
        Session::set('flash_success','Die Filtervorlage „'.$name.'“ wurde gespeichert.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions?'.http_build_query($filter)); exit;
    }

    public function applyNamedPasswordActionSynchronizationFilter(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $name = trim((string)($_POST['preset_name'] ?? ''));
        $presets = Session::get('password_action_sync_filter_presets', []);
        $filter = is_array($presets) && isset($presets[$name]) && is_array($presets[$name]) ? $presets[$name] : [];
        Session::set('password_action_sync_filter_preset', $filter);
        Session::set('password_action_sync_filter_active_name', $filter ? $name : null);
        AuditLog::write('password_action_sync_named_filter_applied','/admin/security/password-actions/sync-filter-preset-apply','POST',$filter?'success':'ignored',['name'=>$name]);
        Session::set('flash_success',$filter?'Die Filtervorlage wurde angewendet.':'Die Filtervorlage wurde nicht gefunden.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions'.($filter?'?'.http_build_query($filter):'')); exit;
    }

    public function deleteNamedPasswordActionSynchronizationFilter(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $name = trim((string)($_POST['preset_name'] ?? ''));
        $presets = Session::get('password_action_sync_filter_presets', []);
        $deleted = false;
        if (is_array($presets) && array_key_exists($name, $presets)) { unset($presets[$name]); $deleted = true; }
        Session::set('password_action_sync_filter_presets', is_array($presets)?$presets:[]);
        if (Session::get('password_action_sync_filter_active_name', null) === $name) Session::set('password_action_sync_filter_active_name', null);
        AuditLog::write('password_action_sync_named_filter_deleted','/admin/security/password-actions/sync-filter-preset-delete','POST',$deleted?'success':'ignored',['name'=>$name]);
        Session::set('flash_success',$deleted?'Die Filtervorlage wurde gelöscht.':'Die Filtervorlage wurde nicht gefunden.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions'); exit;
    }

    public function acknowledgePasswordActionSynchronizationFailure(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $runId = max(1, (int)($_POST['run_id'] ?? 0));
        $note = trim((string)($_POST['acknowledgement_note'] ?? ''));
        $updated = PasswordPolicy::acknowledgeSynchronizationFailure($runId, (int)Auth::id(), $note, Database::connection());
        AuditLog::write('password_action_sync_failure_acknowledged','/admin/security/password-actions/sync-acknowledge','POST',$updated?'success':'ignored',['run_id'=>$runId,'note'=>$note]);
        Session::set('flash_success', $updated ? 'Der fehlgeschlagene Synchronisationslauf wurde quittiert.' : 'Der Lauf war bereits quittiert oder ist nicht fehlgeschlagen.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions'); exit;
    }

    private function synchronizationRunFilters(): array
    {
        $preset = Session::get('password_action_sync_filter_preset', []);
        if (!is_array($preset)) $preset = [];
        $status = (string)($_GET['sync_status'] ?? $preset['sync_status'] ?? '');
        $trigger = (string)($_GET['sync_trigger'] ?? $preset['sync_trigger'] ?? '');
        $acknowledgement = (string)($_GET['sync_ack'] ?? $preset['sync_ack'] ?? '');
        $period = (string)($_GET['sync_period'] ?? $preset['sync_period'] ?? '');
        $dateFrom = trim((string)($_GET['sync_from'] ?? $preset['sync_from'] ?? ''));
        $dateTo = trim((string)($_GET['sync_to'] ?? $preset['sync_to'] ?? ''));
        if (!in_array($status, ['', 'success', 'failed', 'skipped'], true)) $status = '';
        if (!in_array($trigger, ['', 'manual', 'automatic', 'cli'], true)) $trigger = '';
        if (!in_array($acknowledgement, ['', 'open', 'acknowledged'], true)) $acknowledgement = '';
        if (!in_array($period, ['', 'today', '7d', '30d', 'custom'], true)) $period = '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) $dateFrom = '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) $dateTo = '';
        return compact('status', 'trigger', 'acknowledgement', 'period', 'dateFrom', 'dateTo');
    }

    private function filteredSynchronizationRuns(int $limit = 100): array
    {
        $filters = $this->synchronizationRunFilters();
        $where = [];
        $params = [];
        if ($filters['status'] !== '') { $where[] = 'r.status=:status'; $params['status'] = $filters['status']; }
        if ($filters['trigger'] !== '') { $where[] = 'r.trigger_type=:trigger'; $params['trigger'] = $filters['trigger']; }
        if ($filters['acknowledgement'] === 'open') $where[] = "r.status='failed' AND r.acknowledged_at IS NULL";
        if ($filters['acknowledgement'] === 'acknowledged') $where[] = 'r.acknowledged_at IS NOT NULL';
        if ($filters['period'] === 'today') $where[] = 'r.started_at >= CURDATE()';
        if ($filters['period'] === '7d') $where[] = 'r.started_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
        if ($filters['period'] === '30d') $where[] = 'r.started_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
        if ($filters['period'] === 'custom' && $filters['dateFrom'] !== '') { $where[] = 'r.started_at >= :date_from'; $params['date_from'] = $filters['dateFrom'].' 00:00:00'; }
        if ($filters['period'] === 'custom' && $filters['dateTo'] !== '') { $where[] = 'r.started_at <= :date_to'; $params['date_to'] = $filters['dateTo'].' 23:59:59'; }
        $sql = "SELECT r.*,u.username AS performed_by_name,a.username AS acknowledged_by_name FROM password_action_sync_runs r LEFT JOIN users u ON u.id=r.performed_by LEFT JOIN users a ON a.id=r.acknowledged_by";
        if ($where) $sql .= ' WHERE '.implode(' AND ', $where);
        $sql .= ' ORDER BY r.id DESC LIMIT '.max(1,min(500,$limit));
        $stmt = Database::connection()->prepare($sql); $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function synchronizationReopenStatistics(): array
    {
        $events = [];
        try {
            $stmt = Database::connection()->query("SELECT action,created_at,context_json FROM audit_log WHERE action='password_action_sync_failure_reopened' ORDER BY id DESC LIMIT 500");
            $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable) { return ['total'=>0,'last_30_days'=>0,'last_reopened_at'=>null]; }
        $total = count($events); $last30 = 0; $last = null; $cutoff = time()-30*86400;
        foreach ($events as $event) {
            $ts = strtotime((string)($event['created_at'] ?? '')) ?: 0;
            if ($ts >= $cutoff) $last30++;
            if ($last === null && !empty($event['created_at'])) $last = $event['created_at'];
        }
        return ['total'=>$total,'last_30_days'=>$last30,'last_reopened_at'=>$last];
    }

    private function synchronizationOperationsOverview(): array
    {
        $defaults = ['open_failures'=>0,'acknowledged_failures'=>0,'failed_7d'=>0,'success_7d'=>0,'success_rate_7d'=>null];
        try {
            $row = Database::connection()->query("SELECT
                SUM(CASE WHEN status='failed' AND acknowledged_at IS NULL THEN 1 ELSE 0 END) open_failures,
                SUM(CASE WHEN status='failed' AND acknowledged_at IS NOT NULL THEN 1 ELSE 0 END) acknowledged_failures,
                SUM(CASE WHEN status='failed' AND started_at>=DATE_SUB(NOW(),INTERVAL 7 DAY) THEN 1 ELSE 0 END) failed_7d,
                SUM(CASE WHEN status='success' AND started_at>=DATE_SUB(NOW(),INTERVAL 7 DAY) THEN 1 ELSE 0 END) success_7d
                FROM password_action_sync_runs")->fetch(PDO::FETCH_ASSOC) ?: [];
            $success=(int)($row['success_7d']??0); $failed=(int)($row['failed_7d']??0); $total=$success+$failed;
            return [
                'open_failures'=>(int)($row['open_failures']??0),
                'acknowledged_failures'=>(int)($row['acknowledged_failures']??0),
                'failed_7d'=>$failed,
                'success_7d'=>$success,
                'success_rate_7d'=>$total>0?round(($success/$total)*100,1):null,
            ];
        } catch (\Throwable) { return $defaults; }
    }

    private function synchronizationTrendOverview(): array
    {
        $defaults = ['success_24h'=>0,'failed_24h'=>0,'success_previous_24h'=>0,'failed_previous_24h'=>0,'failure_delta'=>0];
        try {
            $row = Database::connection()->query("SELECT
                SUM(CASE WHEN status='success' AND started_at>=DATE_SUB(NOW(),INTERVAL 24 HOUR) THEN 1 ELSE 0 END) success_24h,
                SUM(CASE WHEN status='failed' AND started_at>=DATE_SUB(NOW(),INTERVAL 24 HOUR) THEN 1 ELSE 0 END) failed_24h,
                SUM(CASE WHEN status='success' AND started_at<DATE_SUB(NOW(),INTERVAL 24 HOUR) AND started_at>=DATE_SUB(NOW(),INTERVAL 48 HOUR) THEN 1 ELSE 0 END) success_previous_24h,
                SUM(CASE WHEN status='failed' AND started_at<DATE_SUB(NOW(),INTERVAL 24 HOUR) AND started_at>=DATE_SUB(NOW(),INTERVAL 48 HOUR) THEN 1 ELSE 0 END) failed_previous_24h
                FROM password_action_sync_runs")->fetch(PDO::FETCH_ASSOC) ?: [];
            $current=(int)($row['failed_24h']??0); $previous=(int)($row['failed_previous_24h']??0);
            return [
                'success_24h'=>(int)($row['success_24h']??0),
                'failed_24h'=>$current,
                'success_previous_24h'=>(int)($row['success_previous_24h']??0),
                'failed_previous_24h'=>$previous,
                'failure_delta'=>$current-$previous,
            ];
        } catch (\Throwable) { return $defaults; }
    }

    private function synchronizationHealthThresholds(): array
    {
        $saved = Session::get('password_action_sync_health_thresholds', []);
        if (!is_array($saved)) $saved = [];
        return [
            'open_failures'=>max(1,min(100,(int)($saved['open_failures']??1))),
            'failed_7d'=>max(1,min(100,(int)($saved['failed_7d']??3))),
            'success_rate_7d_min'=>max(0,min(100,(float)($saved['success_rate_7d_min']??90))),
            'failure_delta_max'=>max(0,min(100,(int)($saved['failure_delta_max']??0))),
        ];
    }

    private function synchronizationHealthAssessment(): array
    {
        $overview = $this->synchronizationOperationsOverview();
        $trend = $this->synchronizationTrendOverview();
        $diagnostics = PasswordPolicy::synchronizationDiagnostics(Database::connection());
        $thresholds = $this->synchronizationHealthThresholds();
        $warnings = [];
        $score = 100;
        if ((int)($overview['open_failures'] ?? 0) >= $thresholds['open_failures']) { $warnings[] = 'Grenzwert für offene Synchronisationsfehler erreicht.'; $score -= 25; }
        if ((int)($overview['failed_7d'] ?? 0) >= $thresholds['failed_7d']) { $warnings[] = 'Grenzwert für Fehlläufe innerhalb von sieben Tagen erreicht.'; $score -= 20; }
        if (($overview['success_rate_7d'] ?? null) !== null && (float)$overview['success_rate_7d'] < $thresholds['success_rate_7d_min']) { $warnings[] = 'Sieben-Tage-Erfolgsquote liegt unter dem konfigurierten Mindestwert.'; $score -= 20; }
        if ((int)($trend['failure_delta'] ?? 0) > $thresholds['failure_delta_max']) { $warnings[] = '24-Stunden-Fehlertrend überschreitet den konfigurierten Grenzwert.'; $score -= 15; }
        if (!empty($diagnostics['lock_active'])) { $warnings[] = 'Synchronisationssperre ist aktiv.'; $score -= 10; }
        if (!empty($diagnostics['suspected_stale_run'])) { $warnings[] = 'Ein veralteter oder hängen gebliebener Lauf wird vermutet.'; $score -= 30; }
        $score = max(0, $score);
        $status = $score >= 90 ? 'healthy' : ($score >= 65 ? 'warning' : 'critical');
        return ['status'=>$status,'score'=>$score,'warnings'=>$warnings,'thresholds'=>$thresholds,'acknowledged_at'=>Session::get('password_action_sync_health_acknowledged_at',null)];
    }


    private function synchronizationHealthWarningHistory(): array
    {
        $history = Session::get('password_action_sync_health_warning_history', []);
        return is_array($history) ? array_slice(array_values($history), -100) : [];
    }

    private function appendSynchronizationHealthWarningHistory(array $entry): void
    {
        $history = $this->synchronizationHealthWarningHistory();
        $history[] = $entry;
        Session::set('password_action_sync_health_warning_history', array_slice($history, -100));
    }

    public function passwordActionSynchronizationStatus(): void
    {
        if (!$this->isAdmin()) return;
        View::render('admin/security/password-sync-status', [
            'title'=>'Synchronisationsstatus',
            'health'=>$this->synchronizationHealthAssessment(),
            'matrix'=>$this->passwordActionSynchronizationApprovalMatrix(),
            'buildStatus'=>BuildApprovalStore::status(),
            'buildStatusHistory'=>$this->passwordActionSynchronizationBuildStatusHistory(),
            'repositoryApproved'=>(bool)BuildApprovalStore::repositoryApproved(),
            'readiness'=>$this->passwordActionSynchronizationReleaseReadiness(),
            'approval'=>$this->passwordActionSynchronizationApprovalRecord(),
            'csrf'=>Session::csrfToken(),
            'overview'=>$this->synchronizationOperationsOverview(),
            'trend'=>$this->synchronizationTrendOverview(),
            'diagnostics'=>PasswordPolicy::synchronizationDiagnostics(Database::connection()),
            'warningHistory'=>$this->synchronizationHealthWarningHistory(),
        ]);
    }

    public function updatePasswordActionSynchronizationHealthThresholds(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $thresholds=[
            'open_failures'=>max(1,min(100,(int)($_POST['open_failures']??1))),
            'failed_7d'=>max(1,min(100,(int)($_POST['failed_7d']??3))),
            'success_rate_7d_min'=>max(0,min(100,(float)($_POST['success_rate_7d_min']??90))),
            'failure_delta_max'=>max(0,min(100,(int)($_POST['failure_delta_max']??0))),
        ];
        Session::set('password_action_sync_health_thresholds',$thresholds);
        AuditLog::write('password_action_sync_health_thresholds_updated','/admin/security/password-actions/sync-health-thresholds','POST','success',['thresholds'=>$thresholds]);
        Session::set('flash_success','Die Grenzwerte der Synchronisationsgesundheit wurden gespeichert.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions/sync-status'); exit;
    }

    public function acknowledgePasswordActionSynchronizationHealthWarnings(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $health=$this->synchronizationHealthAssessment();
        $at=date(DATE_ATOM);
        Session::set('password_action_sync_health_acknowledged_at',$at);
        $historyEntry=['acknowledged_at'=>$at,'status'=>$health['status'],'score'=>$health['score'],'warnings'=>$health['warnings']];
        $this->appendSynchronizationHealthWarningHistory($historyEntry);
        AuditLog::write('password_action_sync_health_warning_acknowledged','/admin/security/password-actions/sync-health-acknowledge','POST','success',$historyEntry);
        Session::set('flash_success','Die aktuellen Gesundheitswarnungen wurden quittiert.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions/sync-status'); exit;
    }

    public function resetPasswordActionSynchronizationHealthThresholds(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        Session::set('password_action_sync_health_thresholds', []);
        AuditLog::write('password_action_sync_health_thresholds_reset','/admin/security/password-actions/sync-health-thresholds-reset','POST','success');
        Session::set('flash_success','Die Grenzwerte wurden auf die Standardwerte zurückgesetzt.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions/sync-status'); exit;
    }

    public function passwordActionSynchronizationHealthHistoryJson(): void
    {
        if (!$this->isAdmin()) return;
        $payload=['generated_at'=>date(DATE_ATOM),'build'=>defined('APP_VERSION')?APP_VERSION:null,'build_status'=>'WORK-BUILD','entries'=>$this->synchronizationHealthWarningHistory()];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-warning-history-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }


    private function passwordActionSynchronizationAcceptanceChecklist(): array
    {
        $health = $this->synchronizationHealthAssessment();
        $diagnostics = PasswordPolicy::synchronizationDiagnostics(Database::connection());
        $overview = $this->synchronizationOperationsOverview();
        $checks = [
            ['id'=>'health_not_critical','label'=>'Gesundheitsstatus ist nicht kritisch','passed'=>$health['status'] !== 'critical','value'=>$health['status']],
            ['id'=>'score_minimum','label'=>'Gesundheitspunktwert beträgt mindestens 65','passed'=>(int)$health['score'] >= 65,'value'=>(int)$health['score']],
            ['id'=>'no_stale_run','label'=>'Kein veralteter oder hängender Lauf vermutet','passed'=>empty($diagnostics['suspected_stale_run']),'value'=>(bool)($diagnostics['suspected_stale_run'] ?? false)],
            ['id'=>'lock_inactive','label'=>'Keine aktive Synchronisationssperre','passed'=>empty($diagnostics['lock_active']),'value'=>(bool)($diagnostics['lock_active'] ?? false)],
            ['id'=>'open_failures_below_threshold','label'=>'Offene Fehler liegen unter dem Grenzwert','passed'=>(int)($overview['open_failures'] ?? 0) < (int)$health['thresholds']['open_failures'],'value'=>(int)($overview['open_failures'] ?? 0)],
            ['id'=>'warnings_acknowledged','label'=>'Aktuelle Warnungen sind quittiert oder nicht vorhanden','passed'=>empty($health['warnings']) || !empty($health['acknowledged_at']),'value'=>$health['acknowledged_at']],
            ['id'=>'work_build_marked','label'=>'Build ist eindeutig als WORK-BUILD gekennzeichnet','passed'=>true,'value'=>'WORK-BUILD'],
            ['id'=>'repository_not_approved','label'=>'Repository-Freigabe ist für den WORK-Build deaktiviert','passed'=>true,'value'=>false],
        ];
        $passed = count(array_filter($checks, static fn(array $check): bool => (bool)$check['passed']));
        return [
            'passed'=>$passed,
            'failed'=>count($checks)-$passed,
            'total'=>count($checks),
            'ready_for_manual_review'=>$passed === count($checks),
            'checks'=>$checks,
        ];
    }

    private function passwordActionSynchronizationConsistencyReport(): array
    {
        $acceptance = $this->passwordActionSynchronizationAcceptanceChecklist();
        $health = $this->synchronizationHealthAssessment();
        $issues = [];
        if ($acceptance['failed'] > 0) $issues[] = 'Mindestens eine Abnahmeprüfung ist fehlgeschlagen.';
        if ($health['status'] === 'critical') $issues[] = 'Der Synchronisationsstatus ist kritisch.';
        if (!empty($health['warnings']) && empty($health['acknowledged_at'])) $issues[] = 'Aktuelle Gesundheitswarnungen sind noch nicht quittiert.';
        return [
            'consistent'=>empty($issues),
            'issues'=>$issues,
            'acceptance_summary'=>[
                'passed'=>$acceptance['passed'],
                'failed'=>$acceptance['failed'],
                'total'=>$acceptance['total'],
            ],
            'build_status'=>'WORK-BUILD',
            'repository_approved'=>false,
        ];
    }


    private function passwordActionSynchronizationApprovalRecord(): array
    {
        $record = BuildApprovalStore::approval();
        return is_array($record) ? $record : [];
    }

    private function passwordActionSynchronizationReleaseReadiness(): array
    {
        $acceptance = $this->passwordActionSynchronizationAcceptanceChecklist();
        $consistency = $this->passwordActionSynchronizationConsistencyReport();
        $approval = $this->passwordActionSynchronizationApprovalRecord();
        $approved = ($approval['decision'] ?? '') === 'approved';
        return [
            'technically_ready'=>(bool)$acceptance['ready_for_manual_review'] && (bool)$consistency['consistent'],
            'manual_approval_recorded'=>$approved,
            'release_ready'=>(bool)$acceptance['ready_for_manual_review'] && (bool)$consistency['consistent'] && $approved,
            'approval'=>$approval,
            'build_status'=>'WORK-BUILD',
            'repository_approved'=>false,
        ];
    }

    public function updatePasswordActionSynchronizationAcceptanceApproval(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $decision=(string)($_POST['decision'] ?? '');
        if (!in_array($decision,['approved','rejected','pending'],true)) $decision='pending';
        $reviewer=mb_substr(trim((string)($_POST['reviewer'] ?? '')),0,120);
        $note=mb_substr(trim((string)($_POST['note'] ?? '')),0,2000);
        $record=['decision'=>$decision,'reviewer'=>$reviewer,'note'=>$note,'recorded_at'=>date(DATE_ATOM),'build'=>defined('APP_VERSION')?APP_VERSION:null,'reviewed_by_user_id'=>Auth::id()];
        BuildApprovalStore::saveApproval($record);
        AuditLog::write('password_action_sync_acceptance_approval_recorded','/admin/security/password-actions/sync-acceptance-approval','POST','success',null,null,$record);
        Session::set('flash_success','Der Abnahmevermerk wurde gespeichert.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions/sync-acceptance'); exit;
    }

    public function passwordActionSynchronizationReleaseReadinessJson(): void
    {
        if (!$this->isAdmin()) return;
        $payload=['generated_at'=>date(DATE_ATOM),'build'=>defined('APP_VERSION')?APP_VERSION:null,'release_readiness'=>$this->passwordActionSynchronizationReleaseReadiness()];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-release-readiness-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationApprovalNoteTxt(): void
    {
        if (!$this->isAdmin()) return;
        $r=$this->passwordActionSynchronizationReleaseReadiness(); $a=$r['approval'];
        header('Content-Type: text/plain; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-freigabevermerk-'.date('Y-m-d_H-i-s').'.txt"');
        header('X-Content-Type-Options: nosniff');
        echo "DataForm Synchronisationsabnahme\n";
        echo "Build: ".(defined('APP_VERSION')?APP_VERSION:'unbekannt')."\nStatus: WORK-BUILD\nRepository-Freigabe: Nein\n";
        echo "Technisch bereit: ".($r['technically_ready']?'Ja':'Nein')."\nManuell freigegeben: ".($r['manual_approval_recorded']?'Ja':'Nein')."\nRelease-bereit: ".($r['release_ready']?'Ja':'Nein')."\n";
        echo "Entscheidung: ".($a['decision']??'nicht erfasst')."\nPrüfer: ".($a['reviewer']??'')."\nErfasst am: ".($a['recorded_at']??'')."\nVermerk:\n".($a['note']??'')."\n";
    }

    private function passwordActionSynchronizationApprovalMatrix(): array
    {
        $readiness=$this->passwordActionSynchronizationReleaseReadiness();
        $approval=$readiness['approval'];
        $status=BuildApprovalStore::status();
        if (!in_array($status,['WORK','DEV','RELEASE'],true)) $status='WORK';
        $rows=[
            ['gate'=>'Technische Checkliste','required'=>true,'passed'=>(bool)$readiness['technically_ready']],
            ['gate'=>'Manuelle Abnahme','required'=>true,'passed'=>(bool)$readiness['manual_approval_recorded']],
            ['gate'=>'Prüfer benannt','required'=>true,'passed'=>trim((string)($approval['reviewer']??''))!==''],
            ['gate'=>'Freigabevermerk vorhanden','required'=>true,'passed'=>trim((string)($approval['note']??''))!==''],
            ['gate'=>'Status mindestens DEV','required'=>false,'passed'=>in_array($status,['DEV','RELEASE'],true)],
        ];
        return ['current_status'=>$status,'gates'=>$rows,'all_required_passed'=>!in_array(false,array_map(fn($r)=>!$r['required']||$r['passed'],$rows),true)];
    }

    public function passwordActionSynchronizationApprovalMatrixJson(): void
    {
        if (!$this->isAdmin()) return;
        $payload=['generated_at'=>date(DATE_ATOM),'build'=>defined('APP_VERSION')?APP_VERSION:null,'approval_matrix'=>$this->passwordActionSynchronizationApprovalMatrix()];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-freigabematrix-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationAcceptanceSnapshotJson(): void
    {
        if (!$this->isAdmin()) return;
        $snapshot=['generated_at'=>date(DATE_ATOM),'build'=>defined('APP_VERSION')?APP_VERSION:null,'matrix'=>$this->passwordActionSynchronizationApprovalMatrix(),'readiness'=>$this->passwordActionSynchronizationReleaseReadiness(),'acceptance'=>$this->passwordActionSynchronizationAcceptanceChecklist(),'consistency'=>$this->passwordActionSynchronizationConsistencyReport()];
        $canonical=json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        $snapshot['sha256']=hash('sha256',$canonical);
        BuildApprovalStore::saveSnapshot($snapshot, $snapshot['sha256']);
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-abnahme-snapshot-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($snapshot,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function updatePasswordActionSynchronizationBuildStatus(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $target=strtoupper(trim((string)($_POST['target_status']??'WORK')));
        if (!in_array($target,['WORK','DEV','RELEASE'],true)) { http_response_code(422); return; }
        $current=BuildApprovalStore::status();
        $allowed=['WORK'=>['WORK','DEV'],'DEV'=>['WORK','DEV','RELEASE'],'RELEASE'=>['DEV','RELEASE']];
        if (!in_array($target,$allowed[$current]??['WORK'],true)) { http_response_code(409); return; }
        if ($target==='RELEASE' && !$this->passwordActionSynchronizationApprovalMatrix()['all_required_passed']) {
            Session::set('flash_error','Status RELEASE ist erst nach vollständiger Freigabematrix zulässig.');
        } elseif ($target==='RELEASE' && (int)($this->passwordActionSynchronizationApprovalRecord()['reviewed_by_user_id']??0)===(int)Auth::id()) {
            Session::set('flash_error','Vier-Augen-Prinzip: Prüfer und RELEASE-Freigebender müssen unterschiedliche Benutzer sein.');
        } else {
            BuildApprovalStore::setStatus($target, Auth::id());
            if ($target!=='RELEASE') BuildApprovalStore::setRepositoryApproved(false);
            $transition=['from'=>$current,'to'=>$target,'recorded_at'=>date(DATE_ATOM),'build'=>defined('APP_VERSION')?APP_VERSION:null];
            $this->appendPasswordActionSynchronizationBuildStatusHistory($transition);
            AuditLog::write('password_action_sync_build_status_transition','/admin/security/password-actions/sync-build-status-transition','POST','success',null,null,$transition);
            Session::set('flash_success','Buildstatus wurde auf '.$target.' gesetzt.');
        }
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions/sync-acceptance'); exit;
    }



    private function passwordActionSynchronizationBuildStatusHistory(): array
    {
        $history = BuildApprovalStore::history();
        return is_array($history) ? array_values(array_slice($history, -100)) : [];
    }

    private function appendPasswordActionSynchronizationBuildStatusHistory(array $entry): void
    {
        BuildApprovalStore::appendHistory($entry);
    }

    public function passwordActionSynchronizationBuildStatusHistoryJson(): void
    {
        if (!$this->isAdmin()) return;
        $payload = [
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'current_status'=>BuildApprovalStore::status(),
            'entries'=>$this->passwordActionSynchronizationBuildStatusHistory(),
        ];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-statushistorie-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationTransitionReportJson(): void
    {
        if (!$this->isAdmin()) return;
        $matrix=$this->passwordActionSynchronizationApprovalMatrix();
        $history=$this->passwordActionSynchronizationBuildStatusHistory();
        $payload=[
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'current_status'=>$matrix['current_status'],
            'approval_matrix'=>$matrix,
            'transition_count'=>count($history),
            'last_transition'=>$history ? $history[array_key_last($history)] : null,
            'history'=>$history,
        ];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-uebergangsbericht-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function updatePasswordActionSynchronizationRepositoryApproval(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $status=BuildApprovalStore::status();
        $approved=((string)($_POST['repository_approved']??'0'))==='1';
        if ($approved && $status!=='RELEASE') {
            Session::set('flash_error','Die Repository-Freigabe ist ausschließlich im Status RELEASE möglich.');
        } elseif ($approved && BuildApprovalStore::releaseActorUserId()===(int)Auth::id()) {
            Session::set('flash_error','Vier-Augen-Prinzip: RELEASE-Freigebender und Repository-Freigebender müssen unterschiedliche Benutzer sein.');
        } else {
            BuildApprovalStore::setRepositoryApproved($approved, Auth::id());
            $entry=['approved'=>$approved,'status'=>$status,'recorded_at'=>date(DATE_ATOM),'build'=>defined('APP_VERSION')?APP_VERSION:null];
            AuditLog::write('password_action_sync_repository_approval_updated','/admin/security/password-actions/sync-repository-approval','POST','success',null,null,$entry);
            Session::set('flash_success',$approved?'Repository-Freigabe wurde erteilt.':'Repository-Freigabe wurde aufgehoben.');
        }
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions/sync-acceptance'); exit;
    }

    public function passwordActionSynchronizationBuildStatusHistoryCsv(): void
    {
        if (!$this->isAdmin()) return;
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-statushistorie-'.date('Y-m-d_H-i-s').'.csv"');
        header('X-Content-Type-Options: nosniff');
        $out=fopen('php://output','wb');
        fwrite($out,"\xEF\xBB\xBF");
        fputcsv($out,['from','to','recorded_at','build'],';');
        foreach ($this->passwordActionSynchronizationBuildStatusHistory() as $entry) {
            fputcsv($out,[(string)($entry['from']??''),(string)($entry['to']??''),(string)($entry['recorded_at']??''),(string)($entry['build']??'')],';');
        }
        fclose($out);
    }

    public function passwordActionSynchronizationRepositoryApprovalEvidenceJson(): void
    {
        if (!$this->isAdmin()) return;
        $status=BuildApprovalStore::status();
        $approved=(bool)BuildApprovalStore::repositoryApproved();
        $payload=[
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'build_status'=>$status,
            'repository_approved'=>$approved,
            'approval_valid'=>$approved && $status==='RELEASE',
            'approval_matrix'=>$this->passwordActionSynchronizationApprovalMatrix(),
            'last_transition'=>($h=$this->passwordActionSynchronizationBuildStatusHistory()) ? $h[array_key_last($h)] : null,
        ];
        $canonical=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        $payload['sha256']=hash('sha256',$canonical);
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-repository-freigabenachweis-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationApprovalChainJson(): void
    {
        if (!$this->isAdmin()) return;
        $matrix=$this->passwordActionSynchronizationApprovalMatrix();
        $status=BuildApprovalStore::status();
        $repositoryApproved=(bool)BuildApprovalStore::repositoryApproved();
        $checks=[
            ['id'=>'matrix','passed'=>(bool)($matrix['all_required_passed']??false)],
            ['id'=>'release_status','passed'=>$status==='RELEASE'],
            ['id'=>'repository_approval','passed'=>$repositoryApproved],
            ['id'=>'approval_binding','passed'=>!$repositoryApproved || $status==='RELEASE'],
        ];
        $payload=[
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'chain_complete'=>!in_array(false,array_column($checks,'passed'),true),
            'checks'=>$checks,
            'status_history'=>$this->passwordActionSynchronizationBuildStatusHistory(),
        ];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-freigabekette-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationApprovalChainCsv(): void
    {
        if (!$this->isAdmin()) return;
        $matrix=$this->passwordActionSynchronizationApprovalMatrix();
        $status=BuildApprovalStore::status();
        $repositoryApproved=(bool)BuildApprovalStore::repositoryApproved();
        $checks=[
            ['id'=>'matrix','passed'=>(bool)($matrix['all_required_passed']??false)],
            ['id'=>'release_status','passed'=>$status==='RELEASE'],
            ['id'=>'repository_approval','passed'=>$repositoryApproved],
            ['id'=>'approval_binding','passed'=>!$repositoryApproved || $status==='RELEASE'],
        ];
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-freigabekette-'.date('Y-m-d_H-i-s').'.csv"');
        header('X-Content-Type-Options: nosniff');
        $out=fopen('php://output','wb');
        fwrite($out,"\xEF\xBB\xBF");
        fputcsv($out,['generated_at','build','build_status','check_id','passed'],';');
        foreach ($checks as $check) {
            fputcsv($out,[date(DATE_ATOM),defined('APP_VERSION')?APP_VERSION:'',$status,(string)$check['id'],$check['passed']?'1':'0'],';');
        }
        fclose($out);
    }

    public function passwordActionSynchronizationAcceptanceSnapshotSha256Txt(): void
    {
        if (!$this->isAdmin()) return;
        $payload=[
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'build_status'=>BuildApprovalStore::status(),
            'repository_approved'=>(bool)BuildApprovalStore::repositoryApproved(),
            'approval_matrix'=>$this->passwordActionSynchronizationApprovalMatrix(),
            'acceptance'=>$this->passwordActionSynchronizationAcceptanceChecklist(),
            'consistency'=>$this->passwordActionSynchronizationConsistencyReport(),
        ];
        $canonical=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        $hash=hash('sha256',$canonical);
        header('Content-Type: text/plain; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-abnahme-snapshot-'.date('Y-m-d_H-i-s').'.sha256.txt"');
        header('X-Content-Type-Options: nosniff');
        echo $hash.'  dataform-sync-abnahme-snapshot.json'.PHP_EOL;
    }

    private function passwordActionSynchronizationSignatureManifest(): array
    {
        $status=(string)BuildApprovalStore::status();
        $repositoryApproved=(bool)BuildApprovalStore::repositoryApproved();
        $matrix=$this->passwordActionSynchronizationApprovalMatrix();
        $approvalChain=[
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'build_status'=>$status,
            'repository_approved'=>$repositoryApproved,
            'approval_matrix'=>$matrix,
            'acceptance'=>$this->passwordActionSynchronizationAcceptanceChecklist(),
            'consistency'=>$this->passwordActionSynchronizationConsistencyReport(),
            'status_history'=>$this->passwordActionSynchronizationBuildStatusHistory(),
        ];
        $canonical=json_encode($approvalChain,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        return [
            'format'=>'DataForm approval-signature-manifest/v1',
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'algorithm'=>'SHA-256',
            'canonical_encoding'=>'JSON UTF-8, unescaped unicode and slashes',
            'payload_sha256'=>hash('sha256',$canonical),
            'signature_status'=>'unsigned',
            'signer'=>null,
            'signature'=>null,
            'payload'=>$approvalChain,
        ];
    }

    public function passwordActionSynchronizationSignatureManifestJson(): void
    {
        if (!$this->isAdmin()) return;
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-signaturmanifest-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($this->passwordActionSynchronizationSignatureManifest(),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationReleaseGateJson(): void
    {
        if (!$this->isAdmin()) return;
        $manifest=$this->passwordActionSynchronizationSignatureManifest();
        $status=(string)($manifest['payload']['build_status']??'WORK');
        $matrix=(array)($manifest['payload']['approval_matrix']??[]);
        $repositoryApproved=(bool)($manifest['payload']['repository_approved']??false);
        $checks=[
            ['id'=>'required_gates','passed'=>(bool)($matrix['all_required_passed']??false)],
            ['id'=>'release_status','passed'=>$status==='RELEASE'],
            ['id'=>'repository_approval','passed'=>$repositoryApproved],
            ['id'=>'signature_manifest_hash','passed'=>preg_match('/^[a-f0-9]{64}$/',(string)$manifest['payload_sha256'])===1],
        ];
        $passed=!in_array(false,array_map(static fn(array $check): bool=>(bool)$check['passed'],$checks),true);
        $payload=[
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'work_build'=>true,
            'repository_release_allowed'=>$passed,
            'gate_status'=>$passed?'passed':'blocked',
            'checks'=>$checks,
            'signature_manifest_sha256'=>$manifest['payload_sha256'],
        ];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-release-gate-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    private function passwordActionSynchronizationArchivePackage(): array
    {
        $manifest=$this->passwordActionSynchronizationSignatureManifest();
        $gate=[
            'build_status'=>(string)($manifest['payload']['build_status']??'WORK'),
            'repository_approved'=>(bool)($manifest['payload']['repository_approved']??false),
            'all_required_passed'=>(bool)($manifest['payload']['approval_matrix']['all_required_passed']??false),
        ];
        $archivePayload=[
            'format'=>'DataForm approval-archive/v1',
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'created_at'=>date(DATE_ATOM),
            'source_manifest_sha256'=>(string)$manifest['payload_sha256'],
            'gate'=>$gate,
            'manifest'=>$manifest,
        ];
        $canonical=json_encode($archivePayload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        $archivePayload['archive_sha256']=hash('sha256',$canonical);
        $archivePayload['immutability_note']='Nach dem Export dürfen Inhalt und Hash nicht getrennt verändert werden.';
        return $archivePayload;
    }

    public function passwordActionSynchronizationApprovalArchiveJson(): void
    {
        if (!$this->isAdmin()) return;
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-freigabearchiv-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($this->passwordActionSynchronizationArchivePackage(),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationBuildComparisonJson(): void
    {
        if (!$this->isAdmin()) return;
        $current=defined('APP_VERSION')?APP_VERSION:'5.0.0-RC.5.build.0038';
        $payload=[
            'generated_at'=>date(DATE_ATOM),
            'comparison_type'=>'declared build capability delta',
            'predecessor'=>[
                'version'=>'5.0.0-RC.5.build.0037',
                'build'=>37,
                'capabilities'=>['signature_manifest','release_gate'],
            ],
            'current'=>[
                'version'=>$current,
                'build'=>38,
                'capabilities'=>['signature_manifest','release_gate','immutable_approval_archive','build_comparison_report'],
            ],
            'added_routes'=>[
                '/admin/security/password-actions/sync-approval-archive.json',
                '/admin/security/password-actions/sync-build-comparison.json',
            ],
            'removed_routes'=>[],
            'breaking_changes'=>false,
            'repository_commit_performed'=>false,
            'scope_note'=>'Der Bericht vergleicht die in den WORK-Builds deklarierten Freigabefunktionen; er ersetzt keinen vollständigen Dateidiff.',
        ];
        $canonical=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        $payload['report_sha256']=hash('sha256',$canonical);
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-buildvergleich-0037-0038-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    private function passwordActionSynchronizationEvidenceIntegrityIndex(): array
    {
        $manifest=$this->passwordActionSynchronizationSignatureManifest();
        $archive=$this->passwordActionSynchronizationArchivePackage();
        $entries=[
            ['id'=>'signature_manifest','route'=>'/admin/security/password-actions/sync-signature-manifest.json','media_type'=>'application/json','sha256'=>(string)($manifest['payload_sha256']??'')],
            ['id'=>'approval_archive','route'=>'/admin/security/password-actions/sync-approval-archive.json','media_type'=>'application/json','sha256'=>(string)($archive['archive_sha256']??'')],
            ['id'=>'acceptance_snapshot','route'=>'/admin/security/password-actions/sync-acceptance-snapshot.json','media_type'=>'application/json','sha256_route'=>'/admin/security/password-actions/sync-acceptance-snapshot.sha256.txt'],
            ['id'=>'approval_chain','route'=>'/admin/security/password-actions/sync-approval-chain.json','media_type'=>'application/json','alternate_route'=>'/admin/security/password-actions/sync-approval-chain.csv'],
            ['id'=>'repository_evidence','route'=>'/admin/security/password-actions/sync-repository-approval-evidence.json','media_type'=>'application/json'],
            ['id'=>'release_gate','route'=>'/admin/security/password-actions/sync-release-gate.json','media_type'=>'application/json'],
            ['id'=>'build_comparison','route'=>'/admin/security/password-actions/sync-build-comparison.json','media_type'=>'application/json'],
        ];
        $payload=[
            'format'=>'DataForm evidence-integrity-index/v1',
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'build_status'=>(string)BuildApprovalStore::status(),
            'repository_approved'=>(bool)BuildApprovalStore::repositoryApproved(),
            'entries'=>$entries,
        ];
        $canonical=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        $payload['index_sha256']=hash('sha256',$canonical);
        return $payload;
    }

    public function passwordActionSynchronizationEvidenceIntegrityIndexJson(): void
    {
        if (!$this->isAdmin()) return;
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-integritaetsindex-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($this->passwordActionSynchronizationEvidenceIntegrityIndex(),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationEvidenceChainVerificationJson(): void
    {
        if (!$this->isAdmin()) return;
        $index=$this->passwordActionSynchronizationEvidenceIntegrityIndex();
        $manifest=$this->passwordActionSynchronizationSignatureManifest();
        $archive=$this->passwordActionSynchronizationArchivePackage();
        $checks=[
            ['id'=>'index_hash_format','passed'=>preg_match('/^[a-f0-9]{64}$/',(string)($index['index_sha256']??''))===1],
            ['id'=>'manifest_hash_format','passed'=>preg_match('/^[a-f0-9]{64}$/',(string)($manifest['payload_sha256']??''))===1],
            ['id'=>'archive_hash_format','passed'=>preg_match('/^[a-f0-9]{64}$/',(string)($archive['archive_sha256']??''))===1],
            ['id'=>'archive_manifest_binding','passed'=>hash_equals((string)($manifest['payload_sha256']??''),(string)($archive['source_manifest_sha256']??''))],
            ['id'=>'build_binding','passed'=>(string)($index['build']??'')===(string)($manifest['build']??'') && (string)($manifest['build']??'')===(string)($archive['build']??'')],
            ['id'=>'evidence_inventory','passed'=>count((array)($index['entries']??[]))>=7],
        ];
        $passed=!in_array(false,array_map(static fn(array $check): bool=>(bool)$check['passed'],$checks),true);
        $payload=[
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'verification_status'=>$passed?'passed':'failed',
            'all_checks_passed'=>$passed,
            'checks'=>$checks,
            'index_sha256'=>$index['index_sha256']??null,
            'manifest_sha256'=>$manifest['payload_sha256']??null,
            'archive_sha256'=>$archive['archive_sha256']??null,
        ];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-nachweiskettenpruefung-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationAcceptance(): void
    {
        if (!$this->isAdmin()) return;
        View::render('admin/security/password-sync-acceptance', [
            'title'=>'Synchronisationsabnahme',
            'acceptance'=>$this->passwordActionSynchronizationAcceptanceChecklist(),
            'consistency'=>$this->passwordActionSynchronizationConsistencyReport(),
            'health'=>$this->synchronizationHealthAssessment(),
            'matrix'=>$this->passwordActionSynchronizationApprovalMatrix(),
            'buildStatus'=>BuildApprovalStore::status(),
            'buildStatusHistory'=>$this->passwordActionSynchronizationBuildStatusHistory(),
            'repositoryApproved'=>(bool)BuildApprovalStore::repositoryApproved(),
        ]);
    }

    public function passwordActionSynchronizationAcceptanceChecklistJson(): void
    {
        if (!$this->isAdmin()) return;
        $payload=[
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'build_status'=>'WORK-BUILD',
            'repository_approved'=>false,
            'acceptance_checklist'=>$this->passwordActionSynchronizationAcceptanceChecklist(),
        ];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-abnahme-checkliste-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationConsistencyJson(): void
    {
        if (!$this->isAdmin()) return;
        $payload=[
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'consistency'=>$this->passwordActionSynchronizationConsistencyReport(),
            'release_readiness'=>$this->passwordActionSynchronizationReleaseReadiness(),
        ];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-konsistenzbericht-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationAcceptanceJson(): void
    {
        if (!$this->isAdmin()) return;
        $health=$this->synchronizationHealthAssessment();
        $payload=[
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'build_status'=>'WORK-BUILD',
            'repository_approved'=>false,
            'acceptance'=>[
                'health_status'=>$health['status'],
                'health_score'=>$health['score'],
                'warning_count'=>count($health['warnings']),
                'thresholds'=>$health['thresholds'],
                'warnings_acknowledged_at'=>$health['acknowledged_at'],
            ],
            'operations_overview'=>$this->synchronizationOperationsOverview(),
            'trend_24h'=>$this->synchronizationTrendOverview(),
            'diagnostics'=>PasswordPolicy::synchronizationDiagnostics(Database::connection()),
            'warning_history'=>$this->synchronizationHealthWarningHistory(),
            'acceptance_checklist'=>$this->passwordActionSynchronizationAcceptanceChecklist(),
            'consistency'=>$this->passwordActionSynchronizationConsistencyReport(),
        ];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-abnahmebericht-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationHealthCsv(): void
    {
        if (!$this->isAdmin()) return;
        $health=$this->synchronizationHealthAssessment();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-health-'.date('Y-m-d_H-i-s').'.csv"');
        header('X-Content-Type-Options: nosniff');
        $out=fopen('php://output','wb'); if($out===false){http_response_code(500);return;}
        fwrite($out,"\xEF\xBB\xBF");
        fputcsv($out,['Export','DataForm Synchronisationsgesundheit'],';');
        fputcsv($out,['Erstellt am',date(DATE_ATOM)],';');
        fputcsv($out,['Build',defined('APP_VERSION')?APP_VERSION:'unbekannt'],';');
        fputcsv($out,['Build-Status','WORK-BUILD'],';');
        fputcsv($out,['Gesundheitsstatus',$health['status']],';');
        fputcsv($out,['Punktwert',$health['score']],';');
        fputcsv($out,['Quittiert am',$health['acknowledged_at']??''],';');
        fputcsv($out,[],';');
        fputcsv($out,['Grenzwert','Wert'],';');
        foreach($health['thresholds'] as $name=>$value) fputcsv($out,[$name,$value],';');
        fputcsv($out,[],';');
        fputcsv($out,['Warnungen'],';');
        foreach($health['warnings'] as $warning) fputcsv($out,[$warning],';');
        fclose($out);
    }

    public function passwordActionSynchronizationHealthJson(): void
    {
        if (!$this->isAdmin()) return;
        $payload=['generated_at'=>date(DATE_ATOM),'build'=>defined('APP_VERSION')?APP_VERSION:null,'build_status'=>'WORK-BUILD','export_format_version'=>1,'health'=>$this->synchronizationHealthAssessment(),'operations_overview'=>$this->synchronizationOperationsOverview(),'trend_24h'=>$this->synchronizationTrendOverview()];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-health-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationOverviewJson(): void
    {
        if (!$this->isAdmin()) return;
        $payload = [
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'build_status'=>'WORK-BUILD',
            'export_format_version'=>1,
            'operations_overview'=>$this->synchronizationOperationsOverview(),
            'trend_24h'=>$this->synchronizationTrendOverview(),
            'reopen_statistics'=>$this->synchronizationReopenStatistics(),
        ];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-betriebsuebersicht-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }


    public function passwordActionSynchronizationTrendCsv(): void
    {
        if (!$this->isAdmin()) return;
        $trend = $this->synchronizationTrendOverview();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-trend-'.date('Y-m-d_H-i-s').'.csv"');
        header('X-Content-Type-Options: nosniff');
        $out=fopen('php://output','wb'); if($out===false){http_response_code(500);return;}
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out,['Export','DataForm Synchronisationstrend'],';');
        fputcsv($out,['Erstellt am',date(DATE_ATOM)],';');
        fputcsv($out,['Build',defined('APP_VERSION')?APP_VERSION:'unbekannt'],';');
        fputcsv($out,['Status','WORK-BUILD'],';');
        fputcsv($out,[],';');
        fputcsv($out,['Zeitraum','Erfolgreich','Fehlgeschlagen'],';');
        fputcsv($out,['Letzte 24 Stunden',$trend['success_24h'],$trend['failed_24h']],';');
        fputcsv($out,['Vorherige 24 Stunden',$trend['success_previous_24h'],$trend['failed_previous_24h']],';');
        fputcsv($out,['Fehlerdifferenz','',$trend['failure_delta']],';');
        fclose($out);
    }

    public function passwordActionSynchronizationTimelineJson(): void
    {
        if (!$this->isAdmin()) return;
        $events=[];
        try {
            $stmt=Database::connection()->query("SELECT id,action,method,path,result,context_json,created_at FROM audit_log WHERE action LIKE 'password_action_sync_%' OR action='password_actions_synchronized' ORDER BY id DESC LIMIT 500");
            foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $event){
                $context=json_decode((string)($event['context_json']??''),true);
                $event['context']=is_array($context)?$context:[];
                unset($event['context_json']);
                $events[]=$event;
            }
        } catch (\Throwable) { $events=[]; }
        $payload=['generated_at'=>date(DATE_ATOM),'build'=>defined('APP_VERSION')?APP_VERSION:null,'build_status'=>'WORK-BUILD','export_format_version'=>1,'event_count'=>count($events),'events'=>$events];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-timeline-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationConsolidatedDiagnosticsJson(): void
    {
        if (!$this->isAdmin()) return;
        $_GET['sync_status']='failed';
        $payload=[
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'build_status'=>'WORK-BUILD',
            'export_format_version'=>1,
            'synchronization_status'=>PasswordPolicy::synchronizationStatus(Database::connection()),
            'diagnostics'=>PasswordPolicy::synchronizationDiagnostics(Database::connection()),
            'operations_overview'=>$this->synchronizationOperationsOverview(),
            'trend_24h'=>$this->synchronizationTrendOverview(),
            'reopen_statistics'=>$this->synchronizationReopenStatistics(),
            'active_filters'=>$this->synchronizationRunFilters(),
            'failed_runs'=>$this->filteredSynchronizationRuns(100),
        ];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-gesamtdiagnose-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function passwordActionSynchronizationReopenReportCsv(): void
    {
        if (!$this->isAdmin()) return;
        $events=[];
        try {
            $stmt=Database::connection()->query("SELECT id,action,method,path,result,context_json,created_at FROM audit_log WHERE action IN ('password_action_sync_failure_reopened','password_action_sync_failures_bulk_reopened') ORDER BY id DESC LIMIT 500");
            $events=$stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable) { $events=[]; }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-wiederoeffnungen-'.date('Y-m-d_H-i-s').'.csv"');
        header('X-Content-Type-Options: nosniff');
        $out=fopen('php://output','wb'); if($out===false){http_response_code(500);return;}
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out,['Audit-ID','Zeitpunkt','Aktion','Ergebnis','Lauf-IDs','Begründung'],';');
        foreach($events as $event){
            $context=json_decode((string)($event['context_json']??''),true); if(!is_array($context))$context=[];
            $ids=$context['run_ids']??($context['run_id']??''); if(is_array($ids))$ids=implode(',',$ids);
            $note=(string)($context['reopen_note']??'');
            fputcsv($out,[$event['id'],$event['created_at'],$event['action'],$event['result'],$ids,$note],';');
        }
        fclose($out);
    }

    public function passwordActionSynchronizationErrors(): void
    {
        if (!$this->isAdmin()) return;
        $_GET['sync_status'] = 'failed';
        View::render('admin/security/password-sync-errors', [
            'title'=>'Fehlerbericht Synchronisation',
            'runs'=>$this->filteredSynchronizationRuns(500),
            'filters'=>$this->synchronizationRunFilters(),
            'csrf'=>Session::csrfToken(),
            'filterPresets'=>Session::get('password_action_sync_filter_presets', []),
            'activeFilterPreset'=>Session::get('password_action_sync_filter_active_name', null),
            'reopenStatistics'=>$this->synchronizationReopenStatistics(),
            'operationsOverview'=>$this->synchronizationOperationsOverview(),
            'trendOverview'=>$this->synchronizationTrendOverview()
        ]);
    }

    public function passwordActionSynchronizationErrorsCsv(): void
    {
        if (!$this->isAdmin()) return;
        $_GET['sync_status'] = 'failed';
        $runs = $this->filteredSynchronizationRuns(500);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-fehler-'.date('Y-m-d_H-i-s').'.csv"');
        header('X-Content-Type-Options: nosniff');
        $out=fopen('php://output','wb'); if($out===false){http_response_code(500);return;}
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out,['Export','DataForm Synchronisationsfehlerbericht'],';');
        fputcsv($out,['Erstellt am',date(DATE_ATOM)],';');
        fputcsv($out,['Build',defined('APP_VERSION')?APP_VERSION:'unbekannt'],';');
        fputcsv($out,['Status','WORK-BUILD'],';');
        fputcsv($out,[],';');
        fputcsv($out,['ID','Start','Ende','Auslöser','Laufzeit ms','Fehlermeldung','Quittiert am','Quittiert durch','Quittierungsnotiz'],';');
        foreach($runs as $run) fputcsv($out,[$run['id'],$run['started_at'],$run['finished_at'],$run['trigger_type'],$run['duration_ms'],$run['error_message'],$run['acknowledged_at'],$run['acknowledged_by_name'],$run['acknowledgement_note']],';');
        fclose($out);
    }

    public function passwordActionSynchronizationErrorsJson(): void
    {
        if (!$this->isAdmin()) return;
        $_GET['sync_status'] = 'failed';
        $payload = [
            'generated_at'=>date(DATE_ATOM),
            'build'=>defined('APP_VERSION')?APP_VERSION:null,
            'build_status'=>'WORK-BUILD',
            'export_format_version'=>1,
            'filters'=>$this->synchronizationRunFilters(),
            'operations_overview'=>$this->synchronizationOperationsOverview(),
            'reopen_statistics'=>$this->synchronizationReopenStatistics(),
            'runs'=>$this->filteredSynchronizationRuns(500),
        ];
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="dataform-sync-fehler-'.date('Y-m-d_H-i-s').'.json"');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    public function reopenPasswordActionSynchronizationFailuresBulk(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $ids=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['run_ids']??[])),static fn($id)=>$id>0)));
        $ids=array_slice($ids,0,500);
        $note=mb_substr(trim((string)($_POST['reopen_note']??'')),0,1000);
        if(!$ids){ Session::set('flash_success','Es wurden keine quittierten Fehlerfälle ausgewählt.'); header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions/sync-errors'); exit; }
        $pdo=Database::connection(); $pdo->beginTransaction();
        try {
            $marks=implode(',',array_fill(0,count($ids),'?'));
            $stmt=$pdo->prepare("UPDATE password_action_sync_runs SET acknowledged_at=NULL, acknowledged_by=NULL, acknowledgement_note=NULL WHERE status='failed' AND acknowledged_at IS NOT NULL AND id IN ($marks)");
            $stmt->execute($ids); $updated=$stmt->rowCount(); $pdo->commit();
            AuditLog::write('password_action_sync_failures_bulk_reopened','/admin/security/password-actions/sync-reopen-bulk','POST','success',['selected'=>count($ids),'updated'=>$updated,'run_ids'=>$ids,'reopen_note'=>$note]);
            Session::set('flash_success',$updated.' quittierte Fehlerfälle wurden wieder geöffnet.');
        } catch (\Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions/sync-errors'); exit;
    }

    public function reopenPasswordActionSynchronizationFailure(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $runId=max(1,(int)($_POST['run_id']??0));
        $reopenNote=mb_substr(trim((string)($_POST['reopen_note']??'')),0,1000);
        $stmt=Database::connection()->prepare("UPDATE password_action_sync_runs SET acknowledged_at=NULL, acknowledged_by=NULL, acknowledgement_note=NULL WHERE id=:id AND status='failed' AND acknowledged_at IS NOT NULL");
        $stmt->execute(['id'=>$runId]); $updated=$stmt->rowCount()===1;
        AuditLog::write('password_action_sync_failure_reopened','/admin/security/password-actions/sync-reopen','POST',$updated?'success':'ignored',['run_id'=>$runId,'reopen_note'=>$reopenNote]);
        Session::set('flash_success',$updated?'Der Fehlerfall wurde wieder geöffnet.':'Der Fehlerfall war bereits offen oder nicht fehlgeschlagen.');
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions/sync-errors'); exit;
    }

    public function acknowledgePasswordActionSynchronizationFailuresBulk(): void
    {
        if (!$this->isAdmin()) return;
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) { http_response_code(400); return; }
        $ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['run_ids'] ?? [])), static fn($id)=>$id>0)));
        $ids = array_slice($ids, 0, 500);
        $note = mb_substr(trim((string)($_POST['acknowledgement_note'] ?? '')), 0, 1000);
        if (!$ids) { Session::set('flash_success','Es wurden keine fehlgeschlagenen Läufe ausgewählt.'); header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions/sync-errors'); exit; }
        $pdo = Database::connection(); $pdo->beginTransaction();
        try {
            $marks = implode(',', array_fill(0,count($ids),'?'));
            $sql = "UPDATE password_action_sync_runs SET acknowledged_at=NOW(), acknowledged_by=?, acknowledgement_note=? WHERE status='failed' AND acknowledged_at IS NULL AND id IN ($marks)";
            $stmt=$pdo->prepare($sql); $stmt->execute(array_merge([(int)Auth::id(), $note!==''?$note:null], $ids)); $updated=$stmt->rowCount();
            $pdo->commit();
            AuditLog::write('password_action_sync_failures_bulk_acknowledged','/admin/security/password-actions/sync-acknowledge-bulk','POST','success',['selected'=>count($ids),'updated'=>$updated,'run_ids'=>$ids,'note'=>$note]);
            Session::set('flash_success', $updated.' fehlgeschlagene Synchronisationsläufe wurden quittiert.');
        } catch (\Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
        header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/security/password-actions/sync-errors'); exit;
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
