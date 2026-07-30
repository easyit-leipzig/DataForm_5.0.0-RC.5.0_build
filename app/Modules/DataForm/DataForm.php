<?php
declare(strict_types=1);

namespace EasyDidak\Modules\DataForm;

use EasyDidak\Core\Database;
use PDO;

/**
 * Zentraler Einstiegspunkt des DataForm-Moduls.
 *
 * Das Modul bündelt Schema- und Formularfunktionen. Weitere Tutorials
 * erweitern diese Klasse um CRUD-Formulare und Feldkonfigurationen.
 */
final class DataForm
{
    private PDO $pdo;
    private TableManager $tables;
    private SchemaEditor $schemaEditor;
    private SchemaReader $schemaReader;
    private FormManager $formManager;
    private RecordManager $recordManager;
    private RelationManager $relationManager;
    private ManyToManyManager $manyToManyManager;
    private RelationDesigner $relationDesigner;
    private PackageManager $packageManager;
    private StandalonePackageManager $standalonePackageManager;
    private PackageRegistry $packageRegistry;
    private PackageImportManager $packageImportManager;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->tables = new TableManager($this->pdo);
        $this->schemaEditor = new SchemaEditor($this->pdo);
        $this->schemaReader = new SchemaReader($this->pdo);
        $this->formManager = new FormManager($this->pdo);
        $this->recordManager = new RecordManager($this->pdo);
        $this->relationManager = new RelationManager($this->pdo);
        $this->manyToManyManager = new ManyToManyManager($this->pdo);
        $this->relationDesigner = new RelationDesigner($this->pdo);
        $this->packageManager = new PackageManager($this->pdo);
        $this->standalonePackageManager = new StandalonePackageManager($this->pdo);
        $this->packageRegistry = new PackageRegistry($this->pdo);
        $this->packageImportManager = new PackageImportManager($this->pdo, dirname(__DIR__, 3) . '/storage/package-imports');
    }

    public function tables(): TableManager
    {
        return $this->tables;
    }

    public function schema(): SchemaEditor
    {
        return $this->schemaEditor;
    }

    public function reader(): SchemaReader
    {
        return $this->schemaReader;
    }

    public function forms(): FormManager
    {
        return $this->formManager;
    }

    public function records(): RecordManager
    {
        return $this->recordManager;
    }

    public function relations(): RelationManager
    {
        return $this->relationManager;
    }

    public function manyToMany(): ManyToManyManager
    {
        return $this->manyToManyManager;
    }

    public function relationDesigner(): RelationDesigner
    {
        return $this->relationDesigner;
    }

    public function packages(): PackageManager
    {
        return $this->packageManager;
    }

    public function standalonePackages(): StandalonePackageManager
    {
        return $this->standalonePackageManager;
    }

    public function packageRegistry(): PackageRegistry
    {
        return $this->packageRegistry;
    }

    public function packageImports(): PackageImportManager
    {
        return $this->packageImportManager;
    }
    public function pdo(): PDO
    {
        return $this->pdo;
    }

}
