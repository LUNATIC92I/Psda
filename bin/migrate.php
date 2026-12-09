#!/usr/bin/env php
<?php
declare(strict_types=1);

// Usage: php bin/migrate.php [--fresh]
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Env;

$pdo = Database::connect();
if (in_array('--fresh', $argv, true)) {
    if (Env::get('APP_ENV') === 'production') {
        fwrite(STDERR, "Refusing --fresh in production.\n");
        exit(1);
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $pdo->exec("DROP TABLE `$t`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    echo "Database emptied.\n";
}
$pdo->exec('CREATE TABLE IF NOT EXISTS migrations (name VARCHAR(190) PRIMARY KEY, ran_at DATETIME NOT NULL) ENGINE=InnoDB');
$done = $pdo->query('SELECT name FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
$files = glob(APP_ROOT . '/database/migrations/*.sql');
sort($files);
foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $done, true)) {
        continue;
    }
    $sql = preg_replace('/^--.*$/m', '', (string) file_get_contents($file));
    foreach (array_filter(array_map('trim', explode(";\n", (string) $sql))) as $stmt) {
        $pdo->exec($stmt);
    }
    $pdo->prepare('INSERT INTO migrations (name, ran_at) VALUES (?, ?)')->execute([$name, gmdate('Y-m-d H:i:s')]);
    echo "Migrated: $name\n";
}
echo "Migrations up to date.\n";
