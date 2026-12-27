<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connect(array $config): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $driver = $config['driver'] ?? 'mysql';
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
            PDO::ATTR_TIMEOUT            => 3,
        ];

        try {
            if ($driver === 'sqlite') {
                $dsn = 'sqlite:' . ($config['sqlite_path'] ?? ':memory:');
                self::$pdo = new PDO($dsn, null, null, $options);
                self::$pdo->exec('PRAGMA foreign_keys = ON;');
            } else {
                $dsn = sprintf(
                    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                    $config['host'] ?? '127.0.0.1',
                    (int)($config['port'] ?? 3306),
                    $config['database'] ?? 'bouquetstore_db',
                    $config['charset'] ?? 'utf8mb4'
                );
                self::$pdo = new PDO(
                    $dsn,
                    $config['username'] ?? 'root',
                    $config['password'] ?? '',
                    $options
                );
                self::$pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
            }
        } catch (PDOException $e) {
            throw new PDOException('Database connection failed.', (int)$e->getCode(), $e);
        }

        return self::$pdo;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $config = require dirname(__DIR__, 2) . '/config/database.php';
            return self::connect($config);
        }
        return self::$pdo;
    }

    public static function setInstance(?PDO $pdo): void
    {
        self::$pdo = $pdo;
    }
}
