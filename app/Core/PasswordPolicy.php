<?php
declare(strict_types=1);

namespace EasyDidak\Core;

use PDO;
use RuntimeException;

final class PasswordPolicy
{
    public static function profile(string $securityLevel): array
    {
        return SecurityProfile::effective($securityLevel);
    }

    public static function validate(string $password, string $username, string $securityLevel): void
    {
        $profile = self::profile($securityLevel);
        $minimum = (int)$profile['password_min_length'];
        if (strlen($password) < $minimum || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)
            || !preg_match('/\d/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
            throw new RuntimeException('Das Passwort muss mindestens '.$minimum.' Zeichen sowie Großbuchstaben, Kleinbuchstaben, Ziffern und Sonderzeichen enthalten.');
        }
        if ($username !== '' && stripos($password, $username) !== false) {
            throw new RuntimeException('Das Passwort darf den Anmeldenamen nicht enthalten.');
        }
    }

    public static function assertNotReused(int $userId, string $password, string $securityLevel, ?string $currentHash = null): void
    {
        if ($currentHash !== null && password_verify($password, $currentHash)) {
            throw new RuntimeException('Das neue Passwort darf nicht dem aktuellen Passwort entsprechen.');
        }
        $limit = max(1, (int)self::profile($securityLevel)['password_history_count']);
        $stmt = Database::connection()->prepare('SELECT password_hash FROM password_history WHERE user_id=:id ORDER BY changed_at DESC, id DESC LIMIT '.$limit);
        $stmt->execute(['id'=>$userId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (password_verify($password, (string)$row['password_hash'])) {
                throw new RuntimeException('Dieses Passwort wurde bereits verwendet. Die letzten '.$limit.' Passwörter dürfen nicht erneut benutzt werden.');
            }
        }
    }

    public static function change(int $userId, string $username, string $securityLevel, string $newPassword, bool $forceChange = false): void
    {
        self::validate($newPassword, $username, $securityLevel);
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id=:id FOR UPDATE');
        $pdo->beginTransaction();
        try {
            $stmt->execute(['id'=>$userId]);
            $currentHash = $stmt->fetchColumn();
            if (!is_string($currentHash)) throw new RuntimeException('Benutzer nicht gefunden.');
            self::assertNotReused($userId, $newPassword, $securityLevel, $currentHash);
            $profile = self::profile($securityLevel);
            $expires = date('Y-m-d H:i:s', time() + ((int)$profile['password_max_age_days'] * 86400));
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $pdo->prepare('INSERT INTO password_history(user_id,password_hash,changed_at) VALUES(:id,:hash,NOW())')->execute(['id'=>$userId,'hash'=>$currentHash]);
            $pdo->prepare('UPDATE users SET password_hash=:hash,password_changed_at=NOW(),password_expires_at=:expires,force_password_change=:force WHERE id=:id')
                ->execute(['hash'=>$newHash,'expires'=>$expires,'force'=>$forceChange?1:0,'id'=>$userId]);
            self::trimHistory($pdo, $userId, (int)$profile['password_history_count']);
            self::completePasswordAction($pdo, $userId);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function expiryState(?string $expiresAt, string $securityLevel): string
    {
        if ($expiresAt === null || $expiresAt === '') return 'expired';
        $expires = strtotime($expiresAt);
        if ($expires === false || $expires <= time()) return 'expired';
        $warning = (int)self::profile($securityLevel)['password_warning_days'] * 86400;
        return $expires - time() <= $warning ? 'warning' : 'valid';
    }


    public static function reopenPasswordAction(PDO $pdo, int $userId, string $status, string $actionType, string $note, ?int $performedBy = null): bool
    {
        if (!in_array($status, ['open', 'forced'], true)) {
            throw new RuntimeException('Ungültiger Maßnahmenstatus.');
        }
        $stmt = $pdo->prepare('SELECT status FROM password_action_status WHERE user_id=:id LIMIT 1');
        $stmt->execute(['id'=>$userId]);
        $current = $stmt->fetchColumn();
        if (is_string($current) && $current === $status) {
            return false;
        }
        $pdo->prepare("INSERT INTO password_action_status(user_id,status,last_reminded_at,processed_at,note,updated_by,updated_at)
            VALUES(:user_id,:status,NULL,NULL,:note,:updated_by,NOW())
            ON DUPLICATE KEY UPDATE status=VALUES(status),last_reminded_at=NULL,processed_at=NULL,note=VALUES(note),updated_by=VALUES(updated_by),updated_at=NOW()")
            ->execute(['user_id'=>$userId,'status'=>$status,'note'=>$note,'updated_by'=>$performedBy]);
        $pdo->prepare("INSERT INTO password_action_history(user_id,action_status,action_type,note,performed_by,created_at)
            VALUES(:user_id,:status,:action_type,:note,:performed_by,NOW())")
            ->execute(['user_id'=>$userId,'status'=>$status,'action_type'=>$actionType,'note'=>$note,'performed_by'=>$performedBy]);
        return true;
    }


    public static function synchronizationSettings(?PDO $pdo = null): array
    {
        $pdo ??= Database::connection();
        $defaults = ['enabled'=>0, 'interval_minutes'=>60, 'stale_threshold_minutes'=>15];
        try {
            $stmt = $pdo->query("SELECT setting_key,setting_value FROM security_settings WHERE setting_key IN ('password_action_sync_enabled','password_action_sync_interval_minutes','password_action_sync_stale_threshold_minutes')");
            $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            return [
                'enabled' => (int)($rows['password_action_sync_enabled'] ?? $defaults['enabled']),
                'interval_minutes' => max(5, min(1440, (int)($rows['password_action_sync_interval_minutes'] ?? $defaults['interval_minutes']))),
                'stale_threshold_minutes' => max(5, min(1440, (int)($rows['password_action_sync_stale_threshold_minutes'] ?? $defaults['stale_threshold_minutes']))),
            ];
        } catch (\Throwable) { return $defaults; }
    }

    public static function updateSynchronizationSettings(bool $enabled, int $intervalMinutes, int $staleThresholdMinutes = 15): void
    {
        $pdo = Database::connection();
        $intervalMinutes = max(5, min(1440, $intervalMinutes));
        $staleThresholdMinutes = max(5, min(1440, $staleThresholdMinutes));
        $stmt = $pdo->prepare("INSERT INTO security_settings(setting_key,setting_value,updated_at) VALUES(:k,:v,NOW()) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),updated_at=NOW()");
        $stmt->execute(['k'=>'password_action_sync_enabled','v'=>$enabled?'1':'0']);
        $stmt->execute(['k'=>'password_action_sync_interval_minutes','v'=>(string)$intervalMinutes]);
        $stmt->execute(['k'=>'password_action_sync_stale_threshold_minutes','v'=>(string)$staleThresholdMinutes]);
    }

    public static function synchronizationStatus(?PDO $pdo = null): array
    {
        $pdo ??= Database::connection();
        $settings = self::synchronizationSettings($pdo);
        $last = null;
        try { $last = $pdo->query("SELECT * FROM password_action_sync_runs ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: null; } catch (\Throwable) {}
        $due = false;
        if ($settings['enabled']) {
            $due = !$last || strtotime((string)$last['finished_at']) <= time() - ($settings['interval_minutes'] * 60);
        }
        return ['settings'=>$settings,'last_run'=>$last,'due'=>$due];
    }

    public static function synchronizationDiagnostics(?PDO $pdo = null, ?int $staleMinutes = null): array
    {
        $pdo ??= Database::connection();
        $settings = self::synchronizationSettings($pdo);
        $staleMinutes = $staleMinutes ?? (int)$settings['stale_threshold_minutes'];
        $staleMinutes = max(5, min(1440, $staleMinutes));
        $status = self::synchronizationStatus($pdo);
        $lockName = 'dataform_password_action_sync';
        $lockFree = null;
        try {
            $stmt = $pdo->prepare('SELECT IS_FREE_LOCK(:lock_name)');
            $stmt->execute(['lock_name' => $lockName]);
            $value = $stmt->fetchColumn();
            $lockFree = $value === null ? null : ((int)$value === 1);
        } catch (\Throwable) {}

        $last = $status['last_run'];
        $lastStarted = $last && !empty($last['started_at']) ? strtotime((string)$last['started_at']) : false;
        $ageSeconds = $lastStarted ? max(0, time() - $lastStarted) : null;
        $suspectedStale = $lockFree === false && $ageSeconds !== null && $ageSeconds >= ($staleMinutes * 60);
        $failed24h = 0;
        $averageDuration = 0;
        $totalRuns = 0;
        try {
            $row = $pdo->query("SELECT COUNT(*) total_runs, COALESCE(ROUND(AVG(duration_ms)),0) average_duration_ms, SUM(CASE WHEN status='failed' AND started_at>=DATE_SUB(NOW(),INTERVAL 24 HOUR) THEN 1 ELSE 0 END) failed_24h FROM password_action_sync_runs")->fetch(PDO::FETCH_ASSOC) ?: [];
            $totalRuns = (int)($row['total_runs'] ?? 0);
            $averageDuration = (int)($row['average_duration_ms'] ?? 0);
            $failed24h = (int)($row['failed_24h'] ?? 0);
        } catch (\Throwable) {}

        return [
            'lock_name' => $lockName,
            'lock_free' => $lockFree,
            'stale_threshold_minutes' => $staleMinutes,
            'suspected_stale' => $suspectedStale,
            'last_run_age_seconds' => $ageSeconds,
            'failed_24h' => $failed24h,
            'average_duration_ms' => $averageDuration,
            'total_runs' => $totalRuns,
        ];
    }


    public static function acknowledgeSynchronizationFailure(int $runId, int $adminId, string $note = '', ?PDO $pdo = null): bool
    {
        $pdo ??= Database::connection();
        $note = mb_substr(trim($note), 0, 1000);
        $stmt = $pdo->prepare("UPDATE password_action_sync_runs SET acknowledged_at=NOW(), acknowledged_by=:admin_id, acknowledgement_note=:note WHERE id=:id AND status='failed' AND acknowledged_at IS NULL");
        $stmt->execute(['admin_id'=>$adminId,'note'=>$note !== '' ? $note : null,'id'=>$runId]);
        return $stmt->rowCount() === 1;
    }

    public static function cleanupSynchronizationRuns(int $retentionDays, ?PDO $pdo = null): int
    {
        $pdo ??= Database::connection();
        $retentionDays = max(7, min(3650, $retentionDays));
        $sql = "DELETE FROM password_action_sync_runs
                WHERE finished_at < DATE_SUB(NOW(), INTERVAL {$retentionDays} DAY)
                  AND id NOT IN (SELECT id FROM (SELECT id FROM password_action_sync_runs ORDER BY id DESC LIMIT 20) retained)";
        return (int)$pdo->exec($sql);
    }

    public static function runScheduledSynchronizationIfDue(?PDO $pdo = null): ?array
    {
        $pdo ??= Database::connection();
        $status = self::synchronizationStatus($pdo);
        if (!$status['settings']['enabled'] || !$status['due']) return null;
        return self::synchronizeExpiredActions($pdo, null, 'automatic');
    }

    public static function synchronizeExpiredActions(?PDO $pdo = null, ?int $performedBy = null, string $trigger = 'manual'): array
    {
        $pdo ??= Database::connection();
        $runStartedAt = date('Y-m-d H:i:s');
        $startedAtMicro = microtime(true);
        $lockName = 'dataform_password_action_sync';
        $lockAcquired = false;
        $eligible = 0;
        $reopened = 0;

        try {
            $lockStmt = $pdo->prepare('SELECT GET_LOCK(:lock_name, 0)');
            $lockStmt->execute(['lock_name' => $lockName]);
            $lockAcquired = (int)$lockStmt->fetchColumn() === 1;

            if (!$lockAcquired) {
                $durationMs = (int)round((microtime(true) - $startedAtMicro) * 1000);
                self::writeSynchronizationRun($pdo, $trigger, $runStartedAt, 'skipped', 0, 0, $performedBy, 'Synchronisationslauf übersprungen: Eine andere Ausführung hält bereits die Sperre.', $durationMs, $lockName);
                return [
                    'checked_at' => date(DATE_ATOM),
                    'eligible' => 0,
                    'reopened' => 0,
                    'trigger' => $trigger,
                    'status' => 'skipped',
                    'duration_ms' => $durationMs,
                    'message' => 'Eine andere Synchronisation wird bereits ausgeführt.',
                ];
            }

            $pdo->beginTransaction();
            $stmt = $pdo->query("SELECT u.id
                FROM users u
                LEFT JOIN password_action_status pas ON pas.user_id=u.id
                WHERE u.active=1
                  AND u.password_expires_at IS NOT NULL
                  AND u.password_expires_at<=NOW()
                  AND COALESCE(pas.status,'') NOT IN ('open','forced')
                ORDER BY u.id
                FOR UPDATE");
            $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            $eligible = count($ids);

            foreach ($ids as $userId) {
                if (self::reopenPasswordAction(
                    $pdo,
                    $userId,
                    'open',
                    'system_password_expiry_sync',
                    'Systemseitig wieder geöffnet: Das Passwort ist abgelaufen.',
                    $performedBy
                )) {
                    $reopened++;
                }
            }
            $pdo->commit();

            $durationMs = (int)round((microtime(true) - $startedAtMicro) * 1000);
            self::writeSynchronizationRun($pdo, $trigger, $runStartedAt, 'success', $eligible, $reopened, $performedBy, null, $durationMs, $lockName);

            return [
                'checked_at' => date(DATE_ATOM),
                'eligible' => $eligible,
                'reopened' => $reopened,
                'trigger' => $trigger,
                'status' => 'success',
                'duration_ms' => $durationMs,
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $durationMs = (int)round((microtime(true) - $startedAtMicro) * 1000);
            try {
                self::writeSynchronizationRun($pdo, $trigger, $runStartedAt, 'failed', $eligible, $reopened, $performedBy, mb_substr($e->getMessage(), 0, 1000), $durationMs, $lockName);
            } catch (\Throwable) {
                // Die ursprüngliche Ausnahme bleibt maßgeblich.
            }
            throw $e;
        } finally {
            if ($lockAcquired) {
                try {
                    $release = $pdo->prepare('SELECT RELEASE_LOCK(:lock_name)');
                    $release->execute(['lock_name' => $lockName]);
                } catch (\Throwable) {
                    // Die Verbindung gibt die Sperre spätestens beim Schließen frei.
                }
            }
        }
    }

    private static function writeSynchronizationRun(
        PDO $pdo,
        string $trigger,
        string $startedAt,
        string $status,
        int $eligible,
        int $reopened,
        ?int $performedBy,
        ?string $errorMessage,
        int $durationMs,
        string $lockName
    ): void {
        $log = $pdo->prepare("INSERT INTO password_action_sync_runs
            (trigger_type,started_at,finished_at,status,eligible_count,reopened_count,performed_by,error_message,duration_ms,lock_name)
            VALUES(:trigger,:started,NOW(),:status,:eligible,:reopened,:performed_by,:error_message,:duration_ms,:lock_name)");
        $log->execute([
            'trigger' => $trigger,
            'started' => $startedAt,
            'status' => $status,
            'eligible' => $eligible,
            'reopened' => $reopened,
            'performed_by' => $performedBy,
            'error_message' => $errorMessage,
            'duration_ms' => $durationMs,
            'lock_name' => $lockName,
        ]);
    }

    private static function completePasswordAction(PDO $pdo, int $userId): void
    {
        $note = 'Systemseitig abgeschlossen: Der Benutzer hat sein Passwort erfolgreich geändert.';
        $pdo->prepare("INSERT INTO password_action_status(user_id,status,last_reminded_at,processed_at,note,updated_by,updated_at)
            VALUES(:user_id,'processed',NULL,NOW(),:note,NULL,NOW())
            ON DUPLICATE KEY UPDATE status='processed',processed_at=NOW(),note=VALUES(note),updated_by=NULL,updated_at=NOW()")
            ->execute(['user_id'=>$userId,'note'=>$note]);
        $pdo->prepare("INSERT INTO password_action_history(user_id,action_status,action_type,note,performed_by,created_at)
            VALUES(:user_id,'processed','system_password_changed',:note,NULL,NOW())")
            ->execute(['user_id'=>$userId,'note'=>$note]);
    }

    private static function trimHistory(PDO $pdo, int $userId, int $keep): void
    {
        $keep = max(1, $keep);
        $pdo->exec('DELETE FROM password_history WHERE user_id='.(int)$userId.' AND id NOT IN (SELECT id FROM (SELECT id FROM password_history WHERE user_id='.(int)$userId.' ORDER BY changed_at DESC,id DESC LIMIT '.$keep.') x)');
    }
}
