<?php

require_once dirname(__DIR__) . '/config/paths.php';
require_once CONFIG_PATH . '/config.php';
require_once BOOTSTRAP_PATH . '/autoload.php';

use App\Core\Database;

$pdo = Database::server();

$config = require CONFIG_PATH . '/database.php';

$database = str_replace('`', '``', $config['database']);

$pdo->exec("CREATE DATABASE IF NOT EXISTS `$database`");

$pdo = Database::get();

$pdo->exec("
    CREATE TABLE IF NOT EXISTS migrations (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        migration VARCHAR(255) NOT NULL UNIQUE,
        executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$files = glob(MIGRATIONS_PATH . '/*.php') ?: [];
sort($files);

foreach ($files as $file) {
    $name = basename($file);

    $stmt = $pdo->prepare(
        'SELECT id FROM migrations WHERE migration = ?'
    );

    $stmt->execute([$name]);

    if ($stmt->fetch()) {
        continue;
    }

    $migration = require $file;
    $migration($pdo);

    $stmt = $pdo->prepare(
        'INSERT INTO migrations (migration) VALUES (?)'
    );

    $stmt->execute([$name]);

    echo "Migrated: {$name}" . PHP_EOL;
}
