<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\Session;
use EasyDidak\Core\View;
use EasyDidak\Services\DocumentationHelp;

final class HelpDocumentationController
{
    private function service(): DocumentationHelp
    {
        return new DocumentationHelp(dirname(__DIR__, 2));
    }

    public function index(): void
    {
        $service = $this->service();
        $query = trim((string)($_GET['q'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));
        $workflow = trim((string)($_GET['workflow'] ?? ''));
        $documents = $service->catalog($query, $status);
        if ($workflow !== '') {
            $documents = array_values(array_filter($documents, static fn(array $document): bool => ($document['workflow']['status'] ?? 'draft') === $workflow));
        }

        View::render('admin/help-docs/index', [
            'title' => 'Hilfedokumentation verwalten',
            'documents' => $documents,
            'query' => $query,
            'statusFilter' => $status,
            'workflowFilter' => $workflow,
            'summary' => $service->catalogSummary($documents),
            'history' => $service->changeHistory(12),
        ]);
    }

    public function show(): void
    {
        $document = $this->service()->document(trim((string)($_GET['file'] ?? '')));
        if ($document === null) {
            $this->notFound();
            return;
        }
        View::render('admin/help-docs/show', [
            'title' => 'Hilfedokumentation: ' . $document['title'],
            'document' => $document,
        ]);
    }

    public function edit(): void
    {
        $document = $this->service()->document(trim((string)($_GET['file'] ?? '')));
        if ($document === null) {
            $this->notFound();
            return;
        }
        View::render('admin/help-docs/edit', [
            'title' => 'Hilfedokumentation bearbeiten: ' . $document['title'],
            'document' => $document,
            'csrf' => Session::csrfToken(),
            'error' => null,
            'message' => null,
        ]);
    }

    public function update(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            exit('Ungültiges CSRF-Token.');
        }
        $file = trim((string)($_POST['file'] ?? ''));
        $content = (string)($_POST['content'] ?? '');
        $expectedChecksum = trim((string)($_POST['checksum'] ?? ''));
        $service = $this->service();
        $result = $service->saveDocument($file, $content, $expectedChecksum);
        $document = $service->document($file);
        if ($document === null) {
            $this->notFound();
            return;
        }
        if ($result['ok']) {
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/help-docs/edit?file=' . rawurlencode($file) . '&saved=1');
            exit;
        }
        $document['content'] = $content;
        View::render('admin/help-docs/edit', [
            'title' => 'Hilfedokumentation bearbeiten: ' . $document['title'],
            'document' => $document,
            'csrf' => Session::csrfToken(),
            'error' => $result['message'],
            'message' => null,
        ]);
    }


    public function history(): void
    {
        $file = trim((string)($_GET['file'] ?? ''));
        $service = $this->service();
        $document = $service->document($file);
        if ($document === null) {
            $this->notFound();
            return;
        }
        View::render('admin/help-docs/history', [
            'title' => 'Versionsverlauf: ' . $document['title'],
            'document' => $document,
            'revisions' => $service->revisions($file),
            'csrf' => Session::csrfToken(),
            'restored' => isset($_GET['restored']),
        ]);
    }

    public function compare(): void
    {
        $file = trim((string)($_GET['file'] ?? ''));
        $backup = trim((string)($_GET['backup'] ?? ''));
        $service = $this->service();
        $document = $service->document($file);
        $revision = $service->revision($file, $backup);
        $comparison = $service->compareRevision($file, $backup);
        if ($document === null || $revision === null || $comparison === null) {
            $this->notFound();
            return;
        }
        View::render('admin/help-docs/compare', [
            'title' => 'Version vergleichen: ' . $document['title'],
            'document' => $document,
            'revision' => $revision,
            'comparison' => $comparison,
            'csrf' => Session::csrfToken(),
        ]);
    }

    public function restore(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            exit('Ungültiges CSRF-Token.');
        }
        $file = trim((string)($_POST['file'] ?? ''));
        $backup = trim((string)($_POST['backup'] ?? ''));
        $checksum = trim((string)($_POST['checksum'] ?? ''));
        $result = $this->service()->restoreRevision($file, $backup, $checksum);
        if (!$result['ok']) {
            http_response_code(409);
            exit(htmlspecialchars($result['message'], ENT_QUOTES, 'UTF-8'));
        }
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/help-docs/history?file=' . rawurlencode($file) . '&restored=1');
        exit;
    }


    public function workflow(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            exit('Ungültiges CSRF-Token.');
        }
        $file = trim((string)($_POST['file'] ?? ''));
        $status = trim((string)($_POST['status'] ?? 'draft'));
        $note = trim((string)($_POST['note'] ?? ''));
        $result = $this->service()->setWorkflow($file, $status, $note);
        if (!$result['ok']) {
            http_response_code(422);
            exit(htmlspecialchars($result['message'], ENT_QUOTES, 'UTF-8'));
        }
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/help-docs/show?file=' . rawurlencode($file) . '&workflow=1');
        exit;
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['title' => 'Dokumentation nicht gefunden']);
    }
}
