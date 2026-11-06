<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use PDOException;
use RuntimeException;

class Connection
{
    public static function get(): PDO
    {
        $config = require dirname(__DIR__, 2) . '/config/database.php';

        $dsn = \sprintf('mysql:host=%s;port=$d;dbname=%s', $config['host'], $config['port'], $config['database']);

        try {
            return new PDO($dsn, $config['username'], $config['password']);
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed.', previous: $e);
        }
    }
}
