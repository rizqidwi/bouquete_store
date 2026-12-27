<?php
declare(strict_types=1);

date_default_timezone_set(getenv('TZ') ?: 'Asia/Jakarta');

$rootDir = '/opt/bouquetstore-worker';
require_once $rootDir . '/app/Core/Database.php';
require_once $rootDir . '/app/Core/Model.php';
require_once $rootDir . '/app/Models/TelegramBotModel.php';
require_once $rootDir . '/app/Services/SchemaMigrator.php';
require_once $rootDir . '/app/Services/OrderRecapService.php';
require_once $rootDir . '/app/Services/TelegramBotService.php';

use App\Core\Database;
use App\Models\TelegramBotModel;
use App\Services\SchemaMigrator;
use App\Services\TelegramBotService;

$lockFp = @fopen('/tmp/bouquetstore_scheduler.lock', 'c');
if ($lockFp === false || !flock($lockFp, LOCK_EX | LOCK_NB)) {
    exit(0);
}

try {
    $dbConfig = require $rootDir . '/config/database.php';
    $pdo = Database::connect($dbConfig);

    // Wait until /install has created core tables before migrating/reading bots
    $hasOrders = false;
    try {
        $pdo->query('SELECT 1 FROM orders LIMIT 1');
        $hasOrders = true;
    } catch (Throwable) {
        $hasOrders = false;
    }

    if (!$hasOrders) {
        exit(0);
    }

    SchemaMigrator::ensureUpToDate($pdo);

    $model = new TelegramBotModel($pdo);
    $bots = $model->activeBots();
    $nowHm = date('H:i');
    $today = date('Y-m-d');
    $minute = (int)date('i');
    $hasDbBackupBot = false;

    foreach ($bots as $bot) {
        if (($bot['purpose'] ?? '') === 'DB_BACKUP') {
            $hasDbBackupBot = true;
        }

        // Periodic health check every 15 minutes or on first check
        if ($minute % 15 === 0 || empty($bot['last_health_at'])) {
            TelegramBotService::checkBotHealth($pdo, $bot);
        }

        // Trigger daily scheduled send at exact HH:MM WIB (once per day)
        $sendTime = (string)($bot['send_time'] ?? '');
        $lastRunDate = (string)($bot['last_run_date'] ?? '');
        if ($sendTime === $nowHm && $lastRunDate !== $today) {
            if (($bot['purpose'] ?? '') === 'DB_BACKUP') {
                $retDays = max(1, (int)(getenv('BACKUP_RETENTION_DAYS') ?: 7));
                $res = TelegramBotService::sendDatabaseBackup($pdo, $bot, $dbConfig, '/backups', $retDays, true);
                echo '[' . date('Y-m-d H:i:s') . '] DB_BACKUP bot #' . $bot['id'] . ': ' . $res['message'] . "\n";
            } else {
                $res = TelegramBotService::sendOrderRecap($pdo, $bot, true);
                echo '[' . date('Y-m-d H:i:s') . '] ORDER_RECAP bot #' . $bot['id'] . ': ' . $res['message'] . "\n";
            }
        }
    }

    // Fallback: if no DB_BACKUP bot is configured in Admin UI yet, use .env TELEGRAM_* vars if provided
    if (!$hasDbBackupBot) {
        $envToken = trim((string)(getenv('TELEGRAM_BOT_TOKEN') ?: ''));
        $envChat = trim((string)(getenv('TELEGRAM_CHAT_ID') ?: ''));
        $fallbackTime = trim((string)(getenv('BACKUP_TIME') ?: '02:00'));
        $markerFile = '/backups/.env_backup_last_date';
        $lastEnvDate = is_file($markerFile) ? trim((string)@file_get_contents($markerFile)) : '';

        if ($envToken !== '' && $envChat !== '' && $nowHm === $fallbackTime && $lastEnvDate !== $today) {
            exec('/usr/local/bin/backup.sh 2>&1', $out, $code);
            foreach ($out as $line) {
                echo $line . "\n";
            }
            if ($code === 0) {
                @file_put_contents($markerFile, $today);
            }
        }
    }
} catch (Throwable $e) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s') . '] Scheduler error: ' . $e->getMessage() . "\n");
} finally {
    flock($lockFp, LOCK_UN);
    fclose($lockFp);
}
