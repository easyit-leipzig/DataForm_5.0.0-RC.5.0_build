<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\Database;
use EasyDidak\Core\Session;
use EasyDidak\Core\View;
use EasyDidak\Modules\Migration\MigrationManager;
use RuntimeException;
use Throwable;

final class MigrationController
{
    public function index(): void
    {
        try {
            $manager = $this->manager();
            View::render('admin/migrations/index', [
                'title' => 'Schema- und Migrationsmanager',
                'status' => $manager->status(),
                'history' => $manager->history(),
                'csrf' => Session::csrfToken(),
                'success' => $this->flash('migration_success'),
                'error' => $this->flash('migration_error'),
                'results' => Session::get('migration_results', []),
            ]);
            Session::remove('migration_results');
        } catch (Throwable $e) {
            View::render('admin/migrations/index', [
                'title' => 'Schema- und Migrationsmanager',
                'status' => [
                    'current_version' => null,
                    'latest_available' => null,
                    'counts' => ['total'=>0,'pending'=>0,'success'=>0,'failed'=>0,'changed'=>0],
                    'items' => [],
                ],
                'history' => [],
                'csrf' => Session::csrfToken(),
                'success' => '',
                'error' => $e->getMessage(),
                'results' => [],
            ]);
        }
    }

    public function migrate(): void
    {
        try {
            $this->csrf();
            $confirmation = trim((string)($_POST['confirmation'] ?? ''));
            if ($confirmation !== 'MIGRIEREN') {
                throw new RuntimeException('Die Migration wurde nicht korrekt bestätigt.');
            }

            $key = trim((string)($_POST['migration_key'] ?? ''));
            $results = $this->manager()->migrate($key !== '' ? $key : null);
            Session::set('migration_results', $results);

            $failed = array_filter(
                $results,
                static fn(array $result): bool => $result['status'] === 'failed'
            );
            if ($failed) {
                Session::set('migration_error', 'Mindestens eine Migration ist fehlgeschlagen.');
            } else {
                Session::set('migration_success', 'Die angeforderten Migrationen wurden verarbeitet.');
            }
        } catch (Throwable $e) {
            Session::set('migration_error', $e->getMessage());
        }

        $this->redirect('/admin/migrations');
    }

    private function manager(): MigrationManager
    {
        return new MigrationManager(
            Database::connection(),
            dirname(__DIR__, 2) . '/database/migrations'
        );
    }

    private function csrf(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            throw new RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.');
        }
    }

    private function flash(string $key): string
    {
        $value = (string)Session::get($key, '');
        Session::remove($key);
        return $value;
    }

    private function redirect(string $path): never
    {
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . $path);
        exit;
    }
}
