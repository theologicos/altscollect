<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    public static function server(): PDO
    {
        $config = require CONFIG_PATH . '/database.php';

        $dsn = \sprintf(
            'mysql:host=%s;port=%d',
            $config['host'],
            $config['port'],
        );

        try {
            return new PDO($dsn, $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed.', previous: $e);
        }
    }
    public static function get(): PDO
    {
        $config = require CONFIG_PATH . '/database.php';

        $dsn = \sprintf(
            'mysql:host=%s;port=%d;dbname=%s',
            $config['host'],
            $config['port'],
            $config['database']
        );

        try {
            return new PDO($dsn, $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed.', previous: $e);
        }
    }
}
