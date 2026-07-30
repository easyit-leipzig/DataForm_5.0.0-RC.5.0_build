<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\Session;
use EasyDidak\Core\View;
use EasyDidak\Modules\DataForm\DataForm;
use EasyDidak\Services\SystemRequirements;
use RuntimeException;
use Throwable;

final class PackageController
{
    public function index(): void
    {
        $df = new DataForm();
        View::render('admin/packages/index', [
            'title' => 'DataForm-Paketmanager',
            'forms' => $df->packages()->exportableForms(),
            'exports' => $df->packageRegistry()->latest(100),
            'csrf' => Session::csrfToken(),
            'error' => (string)Session::get('flash_error', ''),
            'success' => (string)Session::get('flash_success', ''),
            'importPreview' => Session::get('package_import_preview'),
            'importResult' => Session::get('package_import_result'),
            'installations' => $df->packageImports()->installationHistory(100),
            'installationDetail' => Session::get('package_installation_detail'),
            'packageCapabilities' => [
                'fileinfo' => extension_loaded('fileinfo'),
                'uploads' => filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOL),
                'zip' => class_exists(\ZipArchive::class),
            ],
        ]);
        Session::remove('flash_error');
        Session::remove('flash_success');
        Session::remove('package_import_result');
        Session::remove('package_installation_detail');
    }

    public function export(): void
    {
        try {
            if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
                throw new RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.');
            }

            $formId = filter_input(INPUT_POST, 'form_id', FILTER_VALIDATE_INT);
            if (!$formId || $formId < 1) {
                throw new RuntimeException('Ungültige DataForm-ID.');
            }

            $dataForm = new DataForm();
            $mode = (string)($_POST['package_mode'] ?? 'import');
            if (!in_array($mode, ['import', 'standalone'], true)) {
                throw new RuntimeException('Ungültige Paketart.');
            }

            $options = [
                'install_table' => isset($_POST['install_table']),
                'include_seed_data' => isset($_POST['include_seed_data']),
                'include_relation_data' => isset($_POST['include_relation_data']),
                'replace_existing_form' => isset($_POST['replace_existing_form']),
                'include_dependency_data' => isset($_POST['include_dependency_data']),
                'dependency_depth' => max(0, min(12, (int)($_POST['dependency_depth'] ?? 5))),
                'dependency_row_limit' => max(1, min(5000, (int)($_POST['dependency_row_limit'] ?? 500))),
            ];

            if ($mode === 'standalone') {
                $package = $dataForm->standalonePackages()->build($formId, $options);
            } else {
                $package = $dataForm->packages()->build($formId, $options);
            }

            $exportedBy = null;
            $user = Session::get('user');
            if (is_array($user)) {
                $exportedBy = (string)($user['username'] ?? $user['email'] ?? '');
                $exportedBy = $exportedBy !== '' ? $exportedBy : null;
            }

            $registryId = $dataForm->packageRegistry()->register(
                $formId,
                $mode,
                $package,
                $options,
                $exportedBy
            );

            header('Content-Type: application/x-httpd-php; charset=UTF-8');
            header('X-easyDidak-Export-Register-ID: ' . $registryId);
            header('Content-Disposition: attachment; filename="' . $package['filename'] . '"');
            header('Content-Length: ' . strlen($package['content']));
            header('X-Content-Type-Options: nosniff');
            echo $package['content'];
            exit;
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/packages');
            exit;
        }
    }
    public function receipt(): void
    {
        try {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new RuntimeException('Ungültige Register-ID.');
            }

            $registry = (new DataForm())->packageRegistry();
            $record = $registry->find($id);
            $content = $registry->receiptText($id);
            $baseName = pathinfo((string)$record['filename'], PATHINFO_FILENAME);
            $filename = $baseName . '_exportnachweis_' . $id . '.txt';

            header('Content-Type: text/plain; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($content));
            header('X-Content-Type-Options: nosniff');
            echo $content;
            exit;
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/packages');
            exit;
        }
    }

    public function importPreview(): void
    {
        try {
            if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
                throw new RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.');
            }
            SystemRequirements::requireExtension('fileinfo', 'Der sichere Paketimport');
            if (!filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOL)) {
                throw new RuntimeException('Der sichere Paketimport ist nicht verfügbar, weil file_uploads in php.ini deaktiviert ist.');
            }
            if (!isset($_FILES['package_file']) || !is_array($_FILES['package_file'])) {
                throw new RuntimeException('Es wurde keine Paketdatei übertragen.');
            }

            $staged = (new DataForm())->packageImports()->stageUploadedFile($_FILES['package_file']);
            Session::set('package_import_preview', $staged);
            Session::set('flash_success', 'Das Paket wurde geprüft. Kontrollieren Sie die Vorschau vor der Installation.');
        } catch (Throwable $e) {
            Session::remove('package_import_preview');
            Session::set('flash_error', $e->getMessage());
        }
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/packages#import');
        exit;
    }

    public function importInstall(): void
    {
        try {
            if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
                throw new RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.');
            }
            if (($_POST['confirmation'] ?? '') !== 'INSTALLIEREN') {
                throw new RuntimeException('Die Installation wurde nicht korrekt bestätigt.');
            }
            $token = (string)($_POST['import_token'] ?? '');
            $result = (new DataForm())->packageImports()->install(
                $token,
                isset($_POST['replace_existing_form']),
                isset($_POST['install_tables'])
            );
            Session::set('package_import_result', $result);
            Session::remove('package_import_preview');
            Session::set('flash_success', 'Das Paket wurde zentral installiert.');
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
        }
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/packages#import');
        exit;
    }

    public function importCancel(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            Session::set('flash_error', 'Die Sicherheitsprüfung ist fehlgeschlagen.');
        } else {
            $preview = Session::get('package_import_preview');
            if (is_array($preview) && isset($preview['token'])) {
                try {
                    (new DataForm())->packageImports()->discard((string)$preview['token']);
                } catch (Throwable $e) {
                    Session::set('flash_error', $e->getMessage());
                }
            }
            Session::remove('package_import_preview');
            if ((string)Session::get('flash_error', '') === '') {
                Session::set('flash_success', 'Der vorbereitete Paketimport wurde sicher gelöscht.');
            }
        }
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/packages#import');
        exit;
    }

    public function installationDetail(): void
    {
        try {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new RuntimeException('Ungültige Installations-ID.');
            }
            $detail = (new DataForm())->packageImports()->installationDetail($id);
            Session::set('package_installation_detail', $detail);
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
        }
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/packages#installations');
        exit;
    }

    public function rollbackInstallation(): void
    {
        try {
            if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
                throw new RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.');
            }
            if (($_POST['confirmation'] ?? '') !== 'ZURÜCKNEHMEN') {
                throw new RuntimeException('Der Rollback wurde nicht korrekt bestätigt.');
            }
            $id = filter_input(INPUT_POST, 'installation_id', FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new RuntimeException('Ungültige Installations-ID.');
            }
            $token = (string)($_POST['rollback_token'] ?? '');
            $result = (new DataForm())->packageImports()->rollback(
                $id,
                $token,
                isset($_POST['drop_created_tables'])
            );
            Session::set(
                'flash_success',
                'Die Installation wurde zurückgenommen. Entfernte Tabellen: '
                . count($result['dropped_tables']) . '.'
            );
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
        }
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/packages#installations');
        exit;
    }

}
