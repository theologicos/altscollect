<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private const PDO_OPTIONS = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    public static function server(): PDO
    {
        $config = require CONFIG_PATH . '/database.php';

        $dsn = \sprintf(
            'mysql:host=%s;port=%d;charset=utf8mb4',
            $config['host'],
            $config['port'],
        );

        return self::connect($dsn, (string) $config['username'], (string) $config['password']);
    }

    public static function get(): PDO
    {
        $config = require CONFIG_PATH . '/database.php';

        $dsn = \sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['host'],
            $config['port'],
            $config['database']
        );

        return self::connect($dsn, (string) $config['username'], (string) $config['password']);
    }

    /**
     * Open a PDO connection and align MySQL's session time_zone with PHP's active timezone.
     */
    private static function connect(string $dsn, string $username, string $password): PDO
    {
        try {
            $pdo = new PDO($dsn, $username, $password, self::PDO_OPTIONS);
            $tz = new \DateTimeZone(date_default_timezone_get());
            $offsetSec = $tz->getOffset(new \DateTimeImmutable('now', $tz));
            $sign = $offsetSec < 0 ? '-' : '+';
            $abs = abs($offsetSec);
            $pdo->exec(sprintf("SET time_zone = '%s%02d:%02d'", $sign, intdiv($abs, 3600), intdiv($abs % 3600, 60)));
            return $pdo;
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed.', previous: $e);
        }
    }
}
