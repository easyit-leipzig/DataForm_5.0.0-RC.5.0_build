<?php
declare(strict_types=1);

use EasyDidak\Controllers\AdminController;
use EasyDidak\Controllers\AuthController;
use EasyDidak\Controllers\HomeController;
use EasyDidak\Controllers\HealthController;
use EasyDidak\Controllers\RelationController;
use EasyDidak\Controllers\FormController;
use EasyDidak\Controllers\TableController;
use EasyDidak\Controllers\PackageController;
use EasyDidak\Controllers\MigrationController;
use EasyDidak\Controllers\HelpDocumentationController;
use EasyDidak\Controllers\SystemCheckController;
use EasyDidak\Controllers\ReleaseGateController;
use EasyDidak\Controllers\AcceptanceWizardController;
use EasyDidak\Controllers\UserController;
use EasyDidak\Controllers\SecurityController;
use EasyDidak\Controllers\TwoFactorController;
use EasyDidak\Controllers\SessionController;
use EasyDidak\Core\Config;
use EasyDidak\Core\ErrorHandler;
use EasyDidak\Core\Router;
use EasyDidak\Core\Session;

require __DIR__ . '/autoload.php';

Config::load(__DIR__);
ErrorHandler::register();
ErrorHandler::sendSecurityHeaders();
Session::start();

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$baseUrl = rtrim(str_replace('/index.php', '', $scriptName), '/');
$baseUrl = $baseUrl === '' ? '' : $baseUrl;

// Aufruf des dynamisch ermittelten Projektpfads ohne abschließenden Slash umleiten.
// Dadurch bleibt die Installation unabhängig vom Ordnernamen.
$requestPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($requestPath === $baseUrl && $baseUrl !== '') {
    header('Location: ' . $baseUrl . '/', true, 302);
    exit;
}

$router = new Router();
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/login/2fa', [TwoFactorController::class, 'challengeForm']);
$router->post('/login/2fa', [TwoFactorController::class, 'challenge']);
$router->get('/account/2fa', [TwoFactorController::class, 'setupForm']);
$router->post('/account/2fa/enable', [TwoFactorController::class, 'enable']);
$router->post('/account/2fa/disable', [TwoFactorController::class, 'disable']);
$router->post('/account/2fa/codes/regenerate', [TwoFactorController::class, 'regenerateCodes']);
$router->post('/account/2fa/devices/revoke', [TwoFactorController::class, 'revokeDevice']);
$router->post('/account/2fa/devices/revoke-all', [TwoFactorController::class, 'revokeAllDevices']);
$router->get('/account/sessions', [SessionController::class, 'account']);
$router->post('/account/sessions/revoke', [SessionController::class, 'revokeOwn']);
$router->post('/account/sessions/revoke-others', [SessionController::class, 'revokeOtherOwn']);
$router->get('/admin/sessions', [SessionController::class, 'admin']);
$router->post('/admin/sessions/revoke', [SessionController::class, 'adminRevoke']);
$router->post('/admin/sessions/revoke-user', [SessionController::class, 'adminRevokeUser']);
$router->get('/', [HomeController::class, 'index']);
$router->get('/health', [HealthController::class, 'index']);
$router->get('/admin', [AdminController::class, 'index']);
$router->get('/admin/users', [UserController::class, 'index']);
$router->get('/admin/security', [SecurityController::class, 'index']);
$router->get('/admin/users/create', [UserController::class, 'create']);
$router->post('/admin/users/store', [UserController::class, 'store']);
$router->get('/admin/users/edit', [UserController::class, 'edit']);
$router->post('/admin/users/update', [UserController::class, 'update']);
$router->post('/admin/users/delete', [UserController::class, 'destroy']);
$router->post('/admin/users/reset-2fa', [UserController::class, 'resetTwoFactor']);
$router->get('/admin/tables', [TableController::class, 'index']);
$router->get('/admin/tables/create', [TableController::class, 'create']);
$router->post('/admin/tables/store', [TableController::class, 'store']);
$router->get('/admin/tables/show', [TableController::class, 'show']);
$router->get('/admin/tables/add-field', [TableController::class, 'addField']);
$router->post('/admin/tables/store-field', [TableController::class, 'storeField']);
$router->get('/admin/tables/edit-field', [TableController::class, 'editField']);
$router->post('/admin/tables/update-field', [TableController::class, 'updateField']);
$router->get('/admin/tables/delete-field', [TableController::class, 'deleteField']);
$router->post('/admin/tables/destroy-field', [TableController::class, 'destroyField']);
$router->get('/admin/tables/rename', [TableController::class, 'rename']);
$router->post('/admin/tables/update-table', [TableController::class, 'updateTable']);
$router->get('/admin/tables/delete', [TableController::class, 'deleteTable']);
$router->post('/admin/tables/destroy-table', [TableController::class, 'destroyTable']);
$router->get('/admin/forms', [FormController::class, 'index']);
$router->get('/admin/forms/create', [FormController::class, 'create']);
$router->post('/admin/forms/store', [FormController::class, 'store']);
$router->get('/admin/forms/edit', [FormController::class, 'edit']);
$router->post('/admin/forms/update', [FormController::class, 'update']);
$router->get('/admin/forms/preview', [FormController::class, 'preview']);
$router->get('/admin/forms/relation-options', [FormController::class, 'relationOptions']);
$router->post('/admin/forms/submit', [FormController::class, 'submit']);
$router->get('/admin/forms/records', [FormController::class, 'records']);
$router->get('/admin/forms/edit-record', [FormController::class, 'editRecord']);
$router->post('/admin/forms/update-record', [FormController::class, 'updateRecord']);
$router->post('/admin/forms/delete-record', [FormController::class, 'deleteRecord']);
$router->get('/admin/forms/properties', [FormController::class, 'properties']);
$router->post('/admin/forms/update-properties', [FormController::class, 'updateProperties']);
$router->post('/admin/forms/duplicate', [FormController::class, 'duplicateForm']);
$router->post('/admin/forms/delete', [FormController::class, 'deleteForm']);
$router->get('/admin/relations', [RelationController::class, 'index']);
$router->get('/admin/relations/create', [RelationController::class, 'create']);
$router->post('/admin/relations/store', [RelationController::class, 'store']);
$router->post('/admin/relations/apply', [RelationController::class, 'apply']);
$router->post('/admin/relations/destroy', [RelationController::class, 'destroy']);
$router->get('/admin/relations/edit', [RelationController::class, 'edit']);
$router->post('/admin/relations/update', [RelationController::class, 'update']);
$router->get('/admin/relations/detect', [RelationController::class, 'detect']);
$router->post('/admin/relations/import-candidate', [RelationController::class, 'importCandidate']);
$router->get('/admin/relations/audit', [RelationController::class, 'audit']);
$router->get('/admin/relations/diagram', [RelationController::class, 'diagram']);
$router->get('/admin/packages', [PackageController::class, 'index']);
$router->post('/admin/packages/export', [PackageController::class, 'export']);
$router->get('/admin/packages/receipt', [PackageController::class, 'receipt']);
$router->post('/admin/packages/import-preview', [PackageController::class, 'importPreview']);
$router->post('/admin/packages/import-install', [PackageController::class, 'importInstall']);
$router->post('/admin/packages/import-cancel', [PackageController::class, 'importCancel']);
$router->get('/admin/packages/installation-detail', [PackageController::class, 'installationDetail']);
$router->post('/admin/packages/rollback', [PackageController::class, 'rollbackInstallation']);
$router->get('/admin/help-docs', [HelpDocumentationController::class, 'index']);
$router->get('/admin/help-docs/show', [HelpDocumentationController::class, 'show']);
$router->get('/admin/help-docs/edit', [HelpDocumentationController::class, 'edit']);
$router->post('/admin/help-docs/update', [HelpDocumentationController::class, 'update']);
$router->get('/admin/help-docs/history', [HelpDocumentationController::class, 'history']);
$router->get('/admin/help-docs/compare', [HelpDocumentationController::class, 'compare']);
$router->post('/admin/help-docs/restore', [HelpDocumentationController::class, 'restore']);
$router->post('/admin/help-docs/workflow', [HelpDocumentationController::class, 'workflow']);
$router->get('/admin/system-check', [SystemCheckController::class, 'index']);
$router->get('/admin/release-gate', [ReleaseGateController::class, 'index']);
$router->get('/admin/acceptance-wizard', [AcceptanceWizardController::class, 'index']);
$router->post('/admin/acceptance-wizard/update', [AcceptanceWizardController::class, 'update']);
$router->get('/admin/migrations', [MigrationController::class, 'index']);
$router->post('/admin/migrations/run', [MigrationController::class, 'migrate']);
$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/',
    $baseUrl
);
