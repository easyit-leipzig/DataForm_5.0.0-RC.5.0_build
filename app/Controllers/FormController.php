<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\Session;
use EasyDidak\Core\View;
use EasyDidak\Modules\DataForm\DataForm;
use RuntimeException;
use Throwable;

final class FormController
{
    public function index(): void
    {
        $df = new DataForm();
        View::render('admin/forms/index', [
            'title' => 'DataForm-Designer',
            'forms' => $df->forms()->all(),
            'success' => $this->flash('flash_success'),
            'error' => $this->flash('flash_error'),
        ]);
    }

    public function create(): void
    {
        $tables = array_values(array_filter(
            (new DataForm())->tables()->listTables(),
            static fn(array $table): bool => !str_starts_with((string)$table['name'], 'dataform_')
        ));
        View::render('admin/forms/create', [
            'title' => 'Neue DataForm',
            'tables' => $tables,
            'csrf' => Session::csrfToken(),
            'error' => '',
        ]);
    }

    public function store(): void
    {
        try {
            $this->csrf();
            $df = new DataForm();
            $table = trim((string)($_POST['table_name'] ?? ''));
            $id = $df->forms()->create(
                trim((string)($_POST['name'] ?? '')),
                $table,
                trim((string)($_POST['description'] ?? '')),
                $df->reader()->columns($table)
            );
            Session::set('flash_success', 'Die DataForm wurde angelegt. Jetzt können die Felder konfiguriert werden.');
            $this->redirect('/admin/forms/edit?id=' . $id);
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
            $this->redirect('/admin/forms/create');
        }
    }


    public function properties(): void
    {
        $id = $this->id();
        $df = new DataForm();
        View::render('admin/forms/properties', [
            'title' => 'DataForm-Eigenschaften',
            'form' => $df->forms()->find($id),
            'csrf' => Session::csrfToken(),
            'success' => $this->flash('flash_success'),
            'error' => $this->flash('flash_error'),
        ]);
    }

    public function updateProperties(): void
    {
        $id = $this->idFromPost();
        try {
            $this->csrf();
            (new DataForm())->forms()->updateProperties($id, $_POST);
            Session::set('flash_success', 'Die DataForm-Eigenschaften wurden gespeichert.');
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
        }
        $this->redirect('/admin/forms/properties?id=' . $id);
    }

    public function duplicateForm(): void
    {
        $id = $this->idFromPost();
        try {
            $this->csrf();
            $newId = (new DataForm())->forms()->duplicate(
                $id,
                trim((string)($_POST['new_name'] ?? ''))
            );
            Session::set('flash_success', 'Die DataForm wurde als inaktive Kopie angelegt.');
            $this->redirect('/admin/forms/properties?id=' . $newId);
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
            $this->redirect('/admin/forms/properties?id=' . $id);
        }
    }

    public function deleteForm(): void
    {
        $id = $this->idFromPost();
        try {
            $this->csrf();
            $form = (new DataForm())->forms()->find($id);
            if (trim((string)($_POST['confirmation'] ?? '')) !== (string)$form['name']) {
                throw new RuntimeException('Der DataForm-Name wurde nicht korrekt bestätigt.');
            }
            (new DataForm())->forms()->delete($id);
            Session::set('flash_success', 'Die DataForm und ihre Feldkonfiguration wurden gelöscht. Die Datentabelle blieb erhalten.');
            $this->redirect('/admin/forms');
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
            $this->redirect('/admin/forms/properties?id=' . $id);
        }
    }

    public function edit(): void
    {
        $id = $this->id();
        $df = new DataForm();
        View::render('admin/forms/edit', [
            'title' => 'DataForm konfigurieren',
            'form' => $df->forms()->find($id),
            'fields' => $df->forms()->fields($id),
            'relationTables' => $df->relations()->tables(),
            'relationColumns' => $this->relationColumns($df),
            'csrf' => Session::csrfToken(),
            'success' => $this->flash('flash_success'),
            'error' => $this->flash('flash_error'),
        ]);
    }

    public function update(): void
    {
        $id = $this->idFromPost();
        try {
            $this->csrf();
            $payload = is_array($_POST['fields'] ?? null) ? $_POST['fields'] : [];
            (new DataForm())->forms()->updateFields($id, $payload);
            Session::set('flash_success', 'Die Feldkonfiguration wurde gespeichert.');
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
        }
        $this->redirect('/admin/forms/edit?id=' . $id);
    }

    public function preview(): void
    {
        $id = $this->id();
        $df = new DataForm();
        View::render('admin/forms/preview', [
            'title' => 'DataForm-Vorschau',
            'form' => $df->forms()->find($id),
            'fields' => $df->forms()->fields($id),
            'fieldOptions' => $this->fieldOptions($df, $df->forms()->fields($id)),
            'csrf' => Session::csrfToken(),
            'success' => $this->flash('flash_success'),
            'error' => $this->flash('flash_error'),
        ]);
    }


    public function relationOptions(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $fieldId = filter_input(INPUT_GET, 'field_id', FILTER_VALIDATE_INT);
            if (!$fieldId || $fieldId < 1) {
                throw new RuntimeException('Ungültige Feld-ID.');
            }

            $parentValue = trim((string)($_GET['parent_value'] ?? ''));
            $df = new DataForm();
            $stmt = $df->pdo()->prepare(
                "SELECT * FROM dataform_fields WHERE id = :id LIMIT 1"
            );
            $stmt->execute(['id' => $fieldId]);
            $field = $stmt->fetch();

            if (!is_array($field)) {
                throw new RuntimeException('Das Auswahlfeld wurde nicht gefunden.');
            }
            if ((string)($field['dependency_parent_field'] ?? '') === '') {
                throw new RuntimeException('Das Auswahlfeld ist nicht als abhängig konfiguriert.');
            }

            echo json_encode([
                'ok' => true,
                'options' => $df->relations()->options($field, $parentValue),
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'error' => $e->getMessage(),
                'options' => [],
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function submit(): void
    {
        $id = $this->idFromPost();
        try {
            $this->csrf();
            $df = new DataForm();
            $form = $df->forms()->find($id);
            if (!(int)($form['is_active'] ?? 1) || !(int)($form['allow_create'] ?? 1)) {
                throw new RuntimeException('Diese DataForm erlaubt derzeit keine neuen Datensätze.');
            }
            $recordId = $df->records()->insert($form, $df->forms()->fields($id), $_POST);
            $message = trim((string)($form['success_message'] ?? ''));
            Session::set('flash_success', $message !== '' ? $message : 'Der Datensatz wurde gespeichert' . ($recordId > 0 ? ' (ID ' . $recordId . ')' : '') . '.');
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
        }
        $this->redirect('/admin/forms/preview?id=' . $id);
    }

    public function records(): void
    {
        $id = $this->id();
        $page = max(1, (int)($_GET['page'] ?? 1));
        $search = trim((string)($_GET['q'] ?? ''));

        $df = new DataForm();
        $form = $df->forms()->find($id);
        $perPage = max(5, min(200, (int)($form['records_per_page'] ?? 20)));
        $fields = $df->forms()->fields($id);

        View::render('admin/forms/records', [
            'title' => 'Datensätze verwalten',
            'form' => $form,
            'fields' => $fields,
            'result' => $df->records()->paginate($form, $fields, $page, $perPage, $search),
            'search' => $search,
            'primaryKey' => (string)$df->reader()->primaryKey((string)$form['table_name'])['COLUMN_NAME'],
            'relationDisplay' => $this->relationDisplay($df, $fields),
            'fieldOptions' => $this->fieldOptions($df, $fields),
            'csrf' => Session::csrfToken(),
            'success' => $this->flash('flash_success'),
            'error' => $this->flash('flash_error'),
        ]);
    }

    public function editRecord(): void
    {
        $formId = $this->id();
        $recordId = $this->recordIdFromGet();
        $df = new DataForm();
        $form = $df->forms()->find($formId);

        View::render('admin/forms/edit-record', [
            'title' => 'Datensatz bearbeiten',
            'form' => $form,
            'fields' => $df->forms()->fields($formId),
            'record' => $df->records()->find($form, $recordId),
            'recordId' => $recordId,
            'fieldOptions' => $this->fieldOptions($df, $df->forms()->fields($formId)),
            'manyToManySelected' => $this->manyToManySelected($df, $df->forms()->fields($formId), $recordId),
            'csrf' => Session::csrfToken(),
            'error' => $this->flash('flash_error'),
        ]);
    }

    public function updateRecord(): void
    {
        $formId = $this->idFromPost();
        $recordId = $this->recordIdFromPost();

        try {
            $this->csrf();
            $df = new DataForm();
            $form = $df->forms()->find($formId);
            $df->records()->update($form, $df->forms()->fields($formId), $recordId, $_POST);
            Session::set('flash_success', 'Der Datensatz wurde aktualisiert.');
            $this->redirect('/admin/forms/records?id=' . $formId);
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
            $this->redirect('/admin/forms/edit-record?id=' . $formId . '&record=' . urlencode((string)$recordId));
        }
    }

    public function deleteRecord(): void
    {
        $formId = $this->idFromPost();
        $recordId = $this->recordIdFromPost();

        try {
            $this->csrf();
            $confirmation = trim((string)($_POST['confirmation'] ?? ''));
            if ($confirmation !== (string)$recordId) {
                throw new RuntimeException('Die Datensatz-ID wurde nicht korrekt bestätigt.');
            }

            $df = new DataForm();
            $form = $df->forms()->find($formId);
            $df->records()->delete($form, $recordId);
            Session::set('flash_success', 'Der Datensatz wurde gelöscht.');
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
        }

        $this->redirect('/admin/forms/records?id=' . $formId);
    }

    private function recordIdFromGet(): string
    {
        $value = trim((string)($_GET['record'] ?? ''));
        if ($value === '' || mb_strlen($value) > 255) {
            throw new RuntimeException('Ungültige Datensatz-ID.');
        }
        return $value;
    }

    private function recordIdFromPost(): string
    {
        $value = trim((string)($_POST['record_id'] ?? ''));
        if ($value === '' || mb_strlen($value) > 255) {
            throw new RuntimeException('Ungültige Datensatz-ID.');
        }
        return $value;
    }


    /** @return array<int,list<string>> */
    private function manyToManySelected(DataForm $df, array $fields, string $recordId): array
    {
        $result = [];
        foreach ($fields as $field) {
            if ((string)$field['widget_type'] === 'many_to_many') {
                $result[(int)$field['id']] = $df->manyToMany()->selected($field, $recordId);
            }
        }
        return $result;
    }

    /** @return array<string,list<array<string,mixed>>> */
    private function relationColumns(DataForm $df): array
    {
        $result = [];
        foreach ($df->relations()->tables() as $table) {
            $name = (string)$table['name'];
            $result[$name] = $df->relations()->columns($name);
        }
        return $result;
    }

    /** @return array<int,list<array{value:string,label:string}>> */
    private function fieldOptions(DataForm $df, array $fields): array
    {
        $result = [];
        foreach ($fields as $field) {
            if (in_array((string)$field['widget_type'], ['select', 'multiselect', 'many_to_many'], true)) {
                $result[(int)$field['id']] = (string)$field['widget_type'] === 'many_to_many'
                    ? $df->manyToMany()->options($field)
                    : $df->relations()->options($field);
            }
        }
        return $result;
    }

    /** @return array<string,array<string,string>> */
    private function relationDisplay(DataForm $df, array $fields): array
    {
        $result = [];
        foreach ($fields as $field) {
            if (!in_array((string)$field['widget_type'], ['select', 'multiselect'], true)) continue;
            $result[(string)$field['column_name']] = [
                'widget' => (string)$field['widget_type'],
                'field_id' => (string)$field['id'],
            ];
        }
        return $result;
    }

    private function csrf(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            throw new RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.');
        }
    }

    private function id(): int
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) throw new RuntimeException('Ungültige Formular-ID.');
        return $id;
    }

    private function idFromPost(): int
    {
        $id = filter_input(INPUT_POST, 'form_id', FILTER_VALIDATE_INT);
        if (!$id || $id < 1) throw new RuntimeException('Ungültige Formular-ID.');
        return $id;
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
