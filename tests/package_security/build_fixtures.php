<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/autoload.php';

use EasyDidak\Modules\DataForm\PackageManifest;

$dir = __DIR__ . '/fixtures';
@mkdir($dir, 0775, true);

$payload = [
    'form' => ['name' => 'phase20_demo', 'table_name' => 'phase20_demo'],
    'fields' => [['column_name' => 'title', 'label' => 'Titel']],
    'table' => [
        'name' => 'phase20_demo',
        'create_sql' => 'CREATE TABLE `phase20_demo` (`id` INT NOT NULL AUTO_INCREMENT, `title` VARCHAR(150) NOT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
    ],
    'dependencies' => ['tables' => []],
    'relations' => [],
    'seed_data' => [['id' => 1, 'title' => 'Sicheres Testpaket']],
];

$write = static function (string $name, array $envelope) use ($dir): void {
    $json = json_encode($envelope, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $encoded = base64_encode(gzencode($json, 9));
    file_put_contents($dir . '/' . $name, "<?php\ndeclare(strict_types=1);\nconst EASYDIDAK_PACKAGE_PAYLOAD = '" . $encoded . "';\n");
};

$valid = PackageManifest::finalize($payload, 'import');
$write('valid_import.php', $valid);

$badHash = $valid;
$badHash['payload']['form']['name'] = 'nach_hash_veraendert';
$write('tampered_hash.php', $badHash);

$multiStatement = $payload;
$multiStatement['table']['create_sql'] .= '; DROP TABLE users';
$write('malicious_multi_statement.php', PackageManifest::finalize($multiStatement, 'import'));

$wrongTarget = $payload;
$wrongTarget['table']['create_sql'] = str_replace('`phase20_demo`', '`users`', $wrongTarget['table']['create_sql']);
$write('wrong_create_target.php', PackageManifest::finalize($wrongTarget, 'import'));

$standalone = PackageManifest::finalize($payload, 'standalone');
$write('wrong_package_type.php', $standalone);

file_put_contents($dir . '/fake_image.php', "\x89PNG\r\n\x1a\nnot-a-package");
file_put_contents($dir . '/wrong_extension.txt', file_get_contents($dir . '/valid_import.php'));

echo "Manipulierte Testpakete erstellt.\n";
