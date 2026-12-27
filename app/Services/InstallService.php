<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use Throwable;

final class InstallService
{
    public static function lockFilePath(): string
    {
        return dirname(__DIR__, 2) . '/storage/installed.lock';
    }

    public static function isInstalled(): bool
    {
        return is_file(self::lockFilePath());
    }

    public static function isDatabaseReady(PDO $pdo): bool
    {
        try {
            $pdo->query('SELECT 1 FROM store_settings LIMIT 1');
            $stmt = $pdo->query('SELECT COUNT(*) FROM admin_users');
            return ((int)$stmt->fetchColumn()) > 0;
        } catch (Throwable) {
            return false;
        }
    }

    public static function checkEnvironment(array $dbConfig): array
    {
        $serverSoftware = (string)($_SERVER['SERVER_SOFTWARE'] ?? php_sapi_name());
        $isApache = stripos($serverSoftware, 'apache') !== false;
        $modRewrite = function_exists('apache_get_modules')
            ? in_array('mod_rewrite', apache_get_modules(), true)
            : null;

        $phpVersionOk = version_compare(PHP_VERSION, '8.0.0', '>=');
        $extPdo = extension_loaded('pdo');
        $extMysql = extension_loaded('pdo_mysql');
        $extMbstring = extension_loaded('mbstring');
        $extJson = extension_loaded('json');

        $rootDir = dirname(__DIR__, 2);
        $writableStorage = is_writable($rootDir . '/storage') || @mkdir($rootDir . '/storage', 0770, true);
        $writableConfig = is_writable($rootDir . '/config/database.php');
        $writableUploads = is_writable($rootDir . '/public/uploads');

        $mysqlStatus = self::probeMysqlServer($dbConfig);

        return [
            'apache' => [
                'detected'        => $isApache,
                'server_software' => $serverSoftware,
                'mod_rewrite'     => $modRewrite,
                'ok'              => $isApache || PHP_SAPI === 'cli-server' || PHP_SAPI === 'cli',
            ],
            'php' => [
                'version' => PHP_VERSION,
                'ok'      => $phpVersionOk && $extPdo && $extMysql,
                'pdo'     => $extPdo,
                'mysql'   => $extMysql,
                'mbstring'=> $extMbstring,
                'json'    => $extJson,
            ],
            'permissions' => [
                'storage' => $writableStorage,
                'config'  => $writableConfig,
                'uploads' => $writableUploads,
                'ok'      => $writableStorage && $writableConfig && $writableUploads,
            ],
            'mysql' => $mysqlStatus,
        ];
    }

    public static function probeMysqlServer(array $dbConfig): array
    {
        $host = (string)($dbConfig['host'] ?? '127.0.0.1');
        $port = (int)($dbConfig['port'] ?? 3306);
        $user = (string)($dbConfig['username'] ?? 'root');
        $pass = (string)($dbConfig['password'] ?? '');

        try {
            $pdo = self::connectServerOnly($host, $port, $user, $pass);
            $ver = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
            return [
                'running' => true,
                'version' => $ver,
                'error'   => null,
            ];
        } catch (Throwable $e) {
            return [
                'running' => false,
                'version' => null,
                'error'   => $e->getMessage(),
            ];
        }
    }

    public static function checkDatabaseStatus(array $dbConfig): array
    {
        $dbName = self::sanitizeDbName((string)($dbConfig['database'] ?? 'bouquetstore_db'));
        $host = (string)($dbConfig['host'] ?? '127.0.0.1');
        $port = (int)($dbConfig['port'] ?? 3306);
        $user = (string)($dbConfig['username'] ?? 'root');
        $pass = (string)($dbConfig['password'] ?? '');

        try {
            $pdo = self::connectServerOnly($host, $port, $user, $pass);
            $stmt = $pdo->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = :db');
            $stmt->execute(['db' => $dbName]);
            $exists = $stmt->fetchColumn() !== false;

            $tables = [];
            $hasCoreTables = false;
            if ($exists) {
                $pdo->exec("USE `{$dbName}`");
                $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
                $hasCoreTables = in_array('store_settings', $tables, true)
                    && in_array('admin_users', $tables, true)
                    && in_array('inventory_items', $tables, true);
            }

            return [
                'server_ok'       => true,
                'db_name'         => $dbName,
                'db_exists'       => $exists,
                'tables_count'    => count($tables),
                'has_core_tables' => $hasCoreTables,
                'error'           => null,
            ];
        } catch (Throwable $e) {
            return [
                'server_ok'       => false,
                'db_name'         => $dbName,
                'db_exists'       => false,
                'tables_count'    => 0,
                'has_core_tables' => false,
                'error'           => $e->getMessage(),
            ];
        }
    }

    public static function createAndImportDatabase(array $dbConfig, bool $withSeed = true): array
    {
        $dbName = self::sanitizeDbName((string)($dbConfig['database'] ?? 'bouquetstore_db'));
        $host = (string)($dbConfig['host'] ?? '127.0.0.1');
        $port = (int)($dbConfig['port'] ?? 3306);
        $user = (string)($dbConfig['username'] ?? 'root');
        $pass = (string)($dbConfig['password'] ?? '');

        $pdo = self::connectServerOnly($host, $port, $user, $pass);
        try {
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (Throwable) {
            // Non-root/managed DB users (e.g. Docker MARIADB_DATABASE) may lack global CREATE privilege
        }
        $pdo->exec("USE `{$dbName}`");

        $rootDir = dirname(__DIR__, 2);
        $schemaCount = self::runSqlFile($pdo, $rootDir . '/database/schema.sql');
        SchemaMigrator::ensureUpToDate($pdo, true);
        $seedCount = 0;
        if ($withSeed && is_file($rootDir . '/database/seed.sql')) {
            $seedCount = self::runSqlFile($pdo, $rootDir . '/database/seed.sql');
        }

        self::writeDatabaseConfig([
            'driver'      => 'mysql',
            'host'        => $host,
            'port'        => $port,
            'database'    => $dbName,
            'username'    => $user,
            'password'    => $pass,
            'charset'     => 'utf8mb4',
            'sqlite_path' => $rootDir . '/database/bouquetstore.sqlite',
        ]);

        return [
            'db_name'           => $dbName,
            'schema_statements' => $schemaCount,
            'seed_statements'   => $seedCount,
        ];
    }

    public static function saveStoreDetails(array $dbConfig, array $input): void
    {
        $pdo = self::connectDatabase($dbConfig);
        $storeName = mb_substr(trim((string)($input['store_name'] ?? 'Bloom & Craft Atelier')), 0, 150);
        $tagline = mb_substr(trim((string)($input['tagline'] ?? '')), 0, 255);
        $address = mb_substr(trim((string)($input['address'] ?? '')), 0, 255);
        $wa = mb_substr(preg_replace('/[^0-9]/', '', (string)($input['whatsapp_number'] ?? '6281234567890')) ?? '6281234567890', 0, 30);
        $hours = mb_substr(trim((string)($input['open_hours'] ?? '08:00 - 20:00 WIB')), 0, 100);
        $qrisName = mb_substr(trim((string)($input['qris_merchant_name'] ?? strtoupper($storeName))), 0, 150);

        $primaryHex = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($input['theme_primary_hex'] ?? '')) ? strtoupper((string)$input['theme_primary_hex']) : '#B05063';
        $bgHex = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($input['theme_bg_hex'] ?? '')) ? strtoupper((string)$input['theme_bg_hex']) : '#FAF7F2';
        $cardHex = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($input['theme_card_hex'] ?? '')) ? strtoupper((string)$input['theme_card_hex']) : '#FFFDFB';

        $exists = (int)$pdo->query('SELECT COUNT(*) FROM store_settings WHERE id = 1')->fetchColumn();
        if ($exists > 0) {
            $stmt = $pdo->prepare(
                'UPDATE store_settings SET
                    store_name = :store_name, tagline = :tagline, address = :address,
                    whatsapp_number = :wa, open_hours = :hours, qris_merchant_name = :qris,
                    theme_primary_hex = :p, theme_bg_hex = :bg, theme_card_hex = :card
                 WHERE id = 1'
            );
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO store_settings (
                    id, store_name, tagline, address, whatsapp_number, open_hours,
                    qris_merchant_name, theme_primary_hex, theme_bg_hex, theme_card_hex
                ) VALUES (1, :store_name, :tagline, :address, :wa, :hours, :qris, :p, :bg, :card)'
            );
        }
        $stmt->execute([
            'store_name' => $storeName ?: 'Bloom & Craft Atelier',
            'tagline'    => $tagline,
            'address'    => $address,
            'wa'         => $wa ?: '6281234567890',
            'hours'      => $hours ?: '08:00 - 20:00 WIB',
            'qris'       => $qrisName ?: strtoupper($storeName),
            'p'          => $primaryHex,
            'bg'         => $bgHex,
            'card'       => $cardHex,
        ]);
    }

    public static function createAdminAndFinalize(array $dbConfig, array $input): array
    {
        $pdo = self::connectDatabase($dbConfig);
        $fullName = mb_substr(trim((string)($input['full_name'] ?? 'Owner Toko')), 0, 120);
        $username = mb_substr(trim((string)($input['username'] ?? '')), 0, 120);
        $password = (string)($input['password'] ?? '');

        $hash = password_hash($password, PASSWORD_BCRYPT);

        // Replace seeded default account so only the newly created owner credentials remain active
        $pdo->exec('DELETE FROM admin_users');
        $stmt = $pdo->prepare(
            'INSERT INTO admin_users (username, password_hash, full_name, role, is_active)
             VALUES (:u, :p, :fn, :role, 1)'
        );
        $stmt->execute([
            'u'    => $username,
            'p'    => $hash,
            'fn'   => $fullName ?: 'Owner Toko',
            'role' => 'Owner / Admin',
        ]);
        $userId = (int)$pdo->lastInsertId();

        $lockDir = dirname(self::lockFilePath());
        if (!is_dir($lockDir)) {
            @mkdir($lockDir, 0770, true);
        }
        file_put_contents(self::lockFilePath(), json_encode([
            'installed_at' => date('c'),
            'database'     => $dbConfig['database'] ?? 'bouquetstore_db',
            'admin_user'   => $username,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return [
            'id'        => $userId,
            'username'  => $username,
            'full_name' => $fullName ?: 'Owner Toko',
            'role'      => 'Owner / Admin',
        ];
    }

    public static function runSqlFile(PDO $pdo, string $filePath): int
    {
        if (!is_file($filePath)) {
            return 0;
        }
        $sql = (string)file_get_contents($filePath);
        $statements = self::splitSqlStatements($sql);
        $executed = 0;

        foreach ($statements as $stmt) {
            $upper = strtoupper(ltrim($stmt));
            if (str_starts_with($upper, 'CREATE DATABASE') || str_starts_with($upper, 'USE ')) {
                continue;
            }
            $pdo->exec($stmt);
            $executed++;
        }
        return $executed;
    }

    public static function splitSqlStatements(string $sql): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $sql) ?: [];
        $cleaned = [];
        foreach ($lines as $line) {
            $trim = ltrim($line);
            if ($trim === '' || str_starts_with($trim, '--') || str_starts_with($trim, '#')) {
                continue;
            }
            $cleaned[] = $line;
        }
        $body = implode("\n", $cleaned);

        $statements = [];
        $buffer = '';
        $inSingle = false;
        $inDouble = false;
        $len = strlen($body);

        for ($i = 0; $i < $len; $i++) {
            $ch = $body[$i];
            $prev = $i > 0 ? $body[$i - 1] : '';

            if ($ch === "'" && !$inDouble && $prev !== '\\') {
                $inSingle = !$inSingle;
            } elseif ($ch === '"' && !$inSingle && $prev !== '\\') {
                $inDouble = !$inDouble;
            } elseif ($ch === ';' && !$inSingle && !$inDouble) {
                $trimmed = trim($buffer);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';
                continue;
            }
            $buffer .= $ch;
        }

        $tail = trim($buffer);
        if ($tail !== '') {
            $statements[] = $tail;
        }
        return $statements;
    }

    public static function sanitizeDbName(string $name): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9_]/', '', trim($name)) ?: 'bouquetstore_db';
        return substr($clean, 0, 64);
    }

    private static function connectServerOnly(string $host, int $port, string $user, string $pass): PDO
    {
        $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port);
        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE          => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT          => 3,
        ]);
    }

    private static function connectDatabase(array $dbConfig): PDO
    {
        $dbName = self::sanitizeDbName((string)($dbConfig['database'] ?? 'bouquetstore_db'));
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            (string)($dbConfig['host'] ?? '127.0.0.1'),
            (int)($dbConfig['port'] ?? 3306),
            $dbName
        );
        return new PDO($dsn, (string)($dbConfig['username'] ?? 'root'), (string)($dbConfig['password'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 3,
        ]);
    }

    private static function writeDatabaseConfig(array $cfg): void
    {
        $path = dirname(__DIR__, 2) . '/config/database.php';
        $content = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($cfg, true) . ";\n";
        @file_put_contents($path, $content);
    }
}
