<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\Session;
use EasyDidak\Core\View;
use EasyDidak\Modules\DataForm\DataForm;
use RuntimeException;
use Throwable;

final class RelationController
{
    public function index(): void
    {
        $df = new DataForm();
        View::render('admin/relations/index', [
            'title' => 'Beziehungen verwalten',
            'relations' => $df->relationDesigner()->all(),
            'forms' => $df->forms()->all(),
            'csrf' => Session::csrfToken(),
            'success' => $this->flash('flash_success'),
            'error' => $this->flash('flash_error'),
        ]);
    }

    public function create(): void
    {
        $df = new DataForm();
        View::render('admin/relations/create', [
            'title' => 'Neue Beziehung',
            'tables' => $df->relationDesigner()->tables(),
            'columns' => $df->relationDesigner()->tableColumns(),
            'forms' => $df->forms()->all(),
            'csrf' => Session::csrfToken(),
            'error' => $this->flash('flash_error'),
        ]);
    }

    public function store(): void
    {
        try {
            $this->csrf();
            (new DataForm())->relationDesigner()->create($_POST);
            Session::set('flash_success', 'Die Beziehung wurde angelegt.');
            $this->redirect('/admin/relations');
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
            $this->redirect('/admin/relations/create');
        }
    }

    public function edit(): void
    {
        $id = $this->positiveInt($_GET['id'] ?? null, 'Beziehungs-ID');
        $df = new DataForm();
        View::render('admin/relations/edit', [
            'title' => 'Beziehung bearbeiten',
            'relation' => $df->relationDesigner()->find($id),
            'tables' => $df->relationDesigner()->tables(),
            'forms' => $df->forms()->all(),
            'csrf' => Session::csrfToken(),
            'error' => $this->flash('flash_error'),
        ]);
    }

    public function update(): void
    {
        $id = 0;
        try {
            $this->csrf();
            $id = $this->positiveInt($_POST['relation_id'] ?? null, 'Beziehungs-ID');
            (new DataForm())->relationDesigner()->update($id, $_POST);
            Session::set('flash_success', 'Die Beziehung wurde aktualisiert.');
            $this->redirect('/admin/relations');
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
            $this->redirect('/admin/relations/edit?id=' . max(1, $id));
        }
    }

    public function detect(): void
    {
        $df = new DataForm();
        View::render('admin/relations/detect', [
            'title' => 'Beziehungen automatisch erkennen',
            'candidates' => $df->relationDesigner()->detectCandidates(),
            'csrf' => Session::csrfToken(),
            'success' => $this->flash('flash_success'),
            'error' => $this->flash('flash_error'),
        ]);
    }

    public function importCandidate(): void
    {
        try {
            $this->csrf();
            $key = trim((string)($_POST['candidate_key'] ?? ''));
            if ($key === '' || mb_strlen($key) > 300) {
                throw new RuntimeException('Der Erkennungsschlüssel ist ungültig.');
            }
            (new DataForm())->relationDesigner()->importCandidate($key);
            Session::set('flash_success', 'Der Vorschlag wurde als zentrale Beziehung übernommen.');
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
        }
        $this->redirect('/admin/relations/detect');
    }


    public function diagram(): void
    {
        $df = new DataForm();
        View::render('admin/relations/diagram', [
            'title' => 'Beziehungsdiagramm',
            'diagram' => $df->relationDesigner()->diagram(),
        ]);
    }

    public function audit(): void
    {
        $df = new DataForm();
        View::render('admin/relations/audit', [
            'title' => 'Relationsprüfung',
            'results' => $df->relationDesigner()->audit(),
        ]);
    }

    public function apply(): void
    {
        try {
            $this->csrf();
            $relationId = $this->positiveInt($_POST['relation_id'] ?? null, 'Beziehungs-ID');
            $formId = $this->positiveInt($_POST['form_id'] ?? null, 'DataForm-ID');
            (new DataForm())->relationDesigner()->applyToForm($relationId, $formId);
            Session::set('flash_success', 'Die Beziehung wurde auf die DataForm übertragen.');
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
        }
        $this->redirect('/admin/relations');
    }

    public function destroy(): void
    {
        try {
            $this->csrf();
            $id = $this->positiveInt($_POST['relation_id'] ?? null, 'Beziehungs-ID');
            $confirmation = trim((string)($_POST['confirmation'] ?? ''));
            if ($confirmation !== (string)$id) {
                throw new RuntimeException('Die Beziehungs-ID wurde nicht korrekt bestätigt.');
            }
            (new DataForm())->relationDesigner()->delete($id);
            Session::set('flash_success', 'Die zentrale Beziehungsdefinition wurde gelöscht.');
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
        }
        $this->redirect('/admin/relations');
    }

    private function csrf(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            throw new RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.');
        }
    }

    private function positiveInt(mixed $value, string $label): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            throw new RuntimeException($label . ' ist ungültig.');
        }
        return (int)$id;
    }

    private function redirect(string $path): never
    {
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . $path);
        exit;
    }

    private function flash(string $key): string
    {
        $value = (string)Session::get($key, '');
        Session::remove($key);
        return $value;
    }
}
