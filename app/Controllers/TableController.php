<?php
declare(strict_types=1);

namespace EasyDidak\Controllers;

use EasyDidak\Core\Session;
use EasyDidak\Core\View;
use EasyDidak\Modules\DataForm\DataForm;
use Throwable;

final class TableController
{
    public function index(): void
    {
        $error = '';
        $tables = [];

        try {
            $tables = (new DataForm())->tables()->listTables();
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        View::render('admin/tables/index', [
            'title' => 'Tabellenverwaltung',
            'tables' => $tables,
            'error' => $error,
        ]);
    }

    public function create(): void
    {
        View::render('admin/tables/create', [
            'title' => 'Neue Tabelle',
            'error' => '',
            'old' => [],
            'csrf' => Session::csrfToken(),
        ]);
    }

    public function store(): void
    {
        $old = $_POST;
        $error = '';

        try {
            if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
                throw new \RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen. Bitte Formular neu öffnen.');
            }

            $fields = [];
            $names = $_POST['field_name'] ?? [];
            $types = $_POST['field_type'] ?? [];
            $lengths = $_POST['field_length'] ?? [];
            $nullable = $_POST['field_nullable'] ?? [];

            if (!is_array($names) || !is_array($types) || !is_array($lengths)) {
                throw new \RuntimeException('Die Felddaten sind ungültig.');
            }

            foreach ($names as $i => $name) {
                $fields[] = [
                    'name' => $name,
                    'type' => $types[$i] ?? 'VARCHAR',
                    'length' => $lengths[$i] ?? '',
                    'nullable' => isset($nullable[$i]),
                ];
            }

            (new DataForm())->schema()->createTable(
                trim((string) ($_POST['table_name'] ?? '')),
                $fields
            );

            Session::set('flash_success', 'Die Tabelle wurde erfolgreich mit dem DataForm-Modul angelegt.');
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/tables');
            exit;
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        View::render('admin/tables/create', [
            'title' => 'Neue Tabelle',
            'error' => $error,
            'old' => $old,
            'csrf' => Session::csrfToken(),
        ]);
    }

    public function show(): void
    {
        $table = trim((string)($_GET['table'] ?? ''));
        $error = '';
        $columns = [];
        try {
            $columns = (new DataForm())->reader()->columns($table);
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
        View::render('admin/tables/show', [
            'title' => 'Tabellenstruktur', 'table' => $table,
            'columns' => $columns, 'error' => $error,
        ]);
    }

    public function addField(): void
    {
        $table = trim((string)($_GET['table'] ?? ''));
        $error = '';
        $columns = [];
        try {
            $columns = (new DataForm())->reader()->columns($table);
        } catch (Throwable $e) { $error = $e->getMessage(); }
        View::render('admin/tables/add-field', [
            'title'=>'Feld ergänzen','table'=>$table,'columns'=>$columns,
            'error'=>$error,'old'=>[],'csrf'=>Session::csrfToken(),
        ]);
    }

    public function storeField(): void
    {
        $table = trim((string)($_POST['table'] ?? ''));
        $error = '';
        $columns = [];
        try {
            if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
                throw new \RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.');
            }
            (new DataForm())->schema()->addField($table, [
                'name'=>$_POST['field_name'] ?? '',
                'type'=>$_POST['field_type'] ?? 'VARCHAR',
                'length'=>$_POST['field_length'] ?? '',
                'nullable'=>isset($_POST['nullable']),
                'default'=>$_POST['default_value'] ?? '',
                'after'=>$_POST['after_field'] ?? '',
            ]);
            Session::set('flash_success', 'Das Feld wurde mit dem DataForm-Modul ergänzt.');
            header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/tables/show?table='.rawurlencode($table));
            exit;
        } catch (Throwable $e) {
            $error=$e->getMessage();
            try { $columns=(new DataForm())->reader()->columns($table); } catch (Throwable) {}
        }
        View::render('admin/tables/add-field', [
            'title'=>'Feld ergänzen','table'=>$table,'columns'=>$columns,
            'error'=>$error,'old'=>$_POST,'csrf'=>Session::csrfToken(),
        ]);
    }

    public function editField(): void
    {
        $table=trim((string)($_GET['table']??''));
        $field=trim((string)($_GET['field']??''));
        $error=''; $column=[]; $columns=[];
        try {
            $df=new DataForm();
            $column=$df->reader()->column($table,$field);
            $columns=$df->reader()->columns($table);
            if ($field==='id' || (string)($column['COLUMN_KEY']??'')==='PRI') {
                throw new \RuntimeException('Das Primärschlüsselfeld kann in dieser Phase nicht bearbeitet werden.');
            }
        } catch (Throwable $e) { $error=$e->getMessage(); }
        View::render('admin/tables/edit-field',[
            'title'=>'Feld bearbeiten','table'=>$table,'field'=>$field,
            'column'=>$column,'columns'=>$columns,'error'=>$error,
            'old'=>[],'csrf'=>Session::csrfToken(),
        ]);
    }

    public function updateField(): void
    {
        $table=trim((string)($_POST['table']??''));
        $original=trim((string)($_POST['original_field']??''));
        $error=''; $column=[]; $columns=[];
        try {
            if (!Session::verifyCsrf($_POST['_csrf']??null)) {
                throw new \RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.');
            }
            (new DataForm())->schema()->modifyField($table,$original,[
                'name'=>$_POST['field_name']??'',
                'type'=>$_POST['field_type']??'VARCHAR',
                'length'=>$_POST['field_length']??'',
                'nullable'=>isset($_POST['nullable']),
                'default'=>$_POST['default_value']??'',
                'position'=>$_POST['position']??'',
            ]);
            $newName=trim((string)($_POST['field_name']??$original));
            Session::set('flash_success','Das Feld wurde mit dem DataForm-Modul geändert.');
            header('Location: '.(defined('BASE_URL')?BASE_URL:'').'/admin/tables/show?table='.rawurlencode($table));
            exit;
        } catch (Throwable $e) {
            $error=$e->getMessage();
            try {
                $df=new DataForm();
                $column=$df->reader()->column($table,$original);
                $columns=$df->reader()->columns($table);
            } catch (Throwable) {}
        }
        View::render('admin/tables/edit-field',[
            'title'=>'Feld bearbeiten','table'=>$table,'field'=>$original,
            'column'=>$column,'columns'=>$columns,'error'=>$error,
            'old'=>$_POST,'csrf'=>Session::csrfToken(),
        ]);
    }

    public function deleteField(): void
    {
        $table = trim((string)($_GET['table'] ?? ''));
        $field = trim((string)($_GET['field'] ?? ''));
        $error = '';
        $column = [];

        try {
            $column = (new DataForm())->reader()->column($table, $field);
            if ($field === 'id' || (string)($column['COLUMN_KEY'] ?? '') === 'PRI') {
                throw new \RuntimeException('Das Primärschlüsselfeld kann nicht gelöscht werden.');
            }
            if ((string)($column['COLUMN_KEY'] ?? '') !== '') {
                throw new \RuntimeException('Indexierte Felder können in dieser Phase nicht gelöscht werden.');
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        View::render('admin/tables/delete-field', [
            'title' => 'Feld löschen',
            'table' => $table,
            'field' => $field,
            'column' => $column,
            'error' => $error,
            'csrf' => Session::csrfToken(),
        ]);
    }

    public function destroyField(): void
    {
        $table = trim((string)($_POST['table'] ?? ''));
        $field = trim((string)($_POST['field'] ?? ''));

        try {
            if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
                throw new \RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.');
            }

            $confirmation = trim((string)($_POST['confirmation'] ?? ''));
            if ($confirmation !== $field) {
                throw new \RuntimeException('Der eingegebene Feldname stimmt nicht überein.');
            }

            (new DataForm())->schema()->dropField($table, $field);
            Session::set('flash_success', 'Das Feld wurde dauerhaft gelöscht.');
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '')
                . '/admin/tables/show?table=' . rawurlencode($table));
            exit;
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '')
                . '/admin/tables/delete-field?table=' . rawurlencode($table)
                . '&field=' . rawurlencode($field));
            exit;
        }
    }


    public function rename(): void
    {
        $table = trim((string)($_GET['table'] ?? ''));
        $error = '';
        $usage = [];

        try {
            $df = new DataForm();
            if (!$df->tables()->exists($table)) {
                throw new \RuntimeException('Die Tabelle wurde nicht gefunden.');
            }
            $usage = $df->tables()->usage($table);
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        View::render('admin/tables/rename', [
            'title' => 'Tabelle umbenennen',
            'table' => $table,
            'usage' => $usage,
            'error' => $error,
            'csrf' => Session::csrfToken(),
        ]);
    }

    public function updateTable(): void
    {
        $oldName = trim((string)($_POST['old_name'] ?? ''));
        $newName = trim((string)($_POST['new_name'] ?? ''));

        try {
            if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
                throw new \RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.');
            }

            $result = (new DataForm())->tables()->rename($oldName, $newName);
            Session::set(
                'flash_success',
                'Die Tabelle wurde von „' . $result['old_name'] . '“ in „'
                . $result['new_name'] . '“ umbenannt. '
                . (int)$result['updated_references']
                . ' DataForm- und Relationsverweise wurden aktualisiert.'
            );
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/tables');
            exit;
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
            header(
                'Location: ' . (defined('BASE_URL') ? BASE_URL : '')
                . '/admin/tables/rename?table=' . rawurlencode($oldName)
            );
            exit;
        }
    }

    public function deleteTable(): void
    {
        $table = trim((string)($_GET['table'] ?? ''));
        $error = '';
        $usage = [];

        try {
            $df = new DataForm();
            if (!$df->tables()->exists($table)) {
                throw new \RuntimeException('Die Tabelle wurde nicht gefunden.');
            }
            $usage = $df->tables()->usage($table);
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        View::render('admin/tables/delete', [
            'title' => 'Tabelle löschen',
            'table' => $table,
            'usage' => $usage,
            'error' => $error,
            'csrf' => Session::csrfToken(),
        ]);
    }

    public function destroyTable(): void
    {
        $table = trim((string)($_POST['table'] ?? ''));

        try {
            if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
                throw new \RuntimeException('Die Sicherheitsprüfung ist fehlgeschlagen.');
            }
            if (trim((string)($_POST['confirmation'] ?? '')) !== $table) {
                throw new \RuntimeException('Der Tabellenname wurde nicht korrekt bestätigt.');
            }

            $removeMetadata = isset($_POST['remove_metadata']);
            (new DataForm())->tables()->drop($table, $removeMetadata);

            Session::set('flash_success', 'Die Tabelle „' . $table . '“ wurde dauerhaft gelöscht.');
            header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/admin/tables');
            exit;
        } catch (Throwable $e) {
            Session::set('flash_error', $e->getMessage());
            header(
                'Location: ' . (defined('BASE_URL') ? BASE_URL : '')
                . '/admin/tables/delete?table=' . rawurlencode($table)
            );
            exit;
        }
    }

}
