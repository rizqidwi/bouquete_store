<?php
declare(strict_types=1);

date_default_timezone_set(getenv('TZ') ?: 'Asia/Jakarta');

$rootDir = is_dir('/opt/bouquetstore-worker/app')
    ? '/opt/bouquetstore-worker'
    : dirname(__DIR__, 2);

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

$backupDir = is_dir('/backups') ? '/backups' : ($rootDir . '/storage/backups');
if (!is_dir($backupDir)) {
    @mkdir($backupDir, 0775, true);
}

function runSchedulerTick(string $rootDir, string $backupDir): void
{
    $lockPath = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'bouquetstore_scheduler.lock';
    $lockFp = @fopen($lockPath, 'c');
    if ($lockFp === false || !flock($lockFp, LOCK_EX | LOCK_NB)) {
        if (is_resource($lockFp)) {
            fclose($lockFp);
        }
        return;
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
            return;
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

            // Trigger daily scheduled send within a 15-minute window after send_time (once per day)
            $sendTime = (string)($bot['send_time'] ?? '');
            $lastRunDate = (string)($bot['last_run_date'] ?? '');
            $isDueNow = false;
            if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $sendTime, $tm)) {
                $sendMins = ((int)$tm[1] * 60) + (int)$tm[2];
                $nowMins = ((int)date('H') * 60) + (int)date('i');
                $diffMins = $nowMins - $sendMins;
                $isDueNow = ($diffMins >= 0 && $diffMins <= 15);
            }
            if ($isDueNow && $lastRunDate !== $today) {
                if (($bot['purpose'] ?? '') === 'DB_BACKUP') {
                    $retDays = max(1, (int)(getenv('BACKUP_RETENTION_DAYS') ?: 7));
                    $res = TelegramBotService::sendDatabaseBackup($pdo, $bot, $dbConfig, $backupDir, $retDays, true);
                    echo '[' . date('Y-m-d H:i:s') . '] DB_BACKUP bot #' . $bot['id'] . ': ' . $res['message'] . "\n";
                } else {
                    $res = TelegramBotService::sendOrderRecap($pdo, $bot, true);
                    echo '[' . date('Y-m-d H:i:s') . '] ORDER_RECAP bot #' . $bot['id'] . ': ' . $res['message'] . "\n";
                }
            }
        }

        // Fallback: if no DB_BACKUP bot is configured in Admin UI yet, use .env TELEGRAM_* vars if provided
        if (!$hasDbBackupBot && is_file('/usr/local/bin/backup.sh')) {
            $envToken = trim((string)(getenv('TELEGRAM_BOT_TOKEN') ?: ''));
            $envChat = trim((string)(getenv('TELEGRAM_CHAT_ID') ?: ''));
            $fallbackTime = trim((string)(getenv('BACKUP_TIME') ?: '02:00'));
            $markerFile = $backupDir . '/.env_backup_last_date';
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
}

$isDaemon = in_array('--daemon', $argv ?? [], true);
if (!$isDaemon) {
    runSchedulerTick($rootDir, $backupDir);
    exit(0);
}

echo '[' . date('Y-m-d H:i:s') . "] Telegram scheduler daemon started (TZ=" . date_default_timezone_get() . ").\n";
$lastCheckedMinute = '';
while (true) {
    $currentMinute = date('Y-m-d H:i');
    if ($currentMinute !== $lastCheckedMinute) {
        $lastCheckedMinute = $currentMinute;
        runSchedulerTick($rootDir, $backupDir);
    }
    sleep(10);
}
