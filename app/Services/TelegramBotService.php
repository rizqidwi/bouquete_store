<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\TelegramBotModel;
use CURLFile;
use PDO;
use Throwable;

final class TelegramBotService
{
    private const API_BASE = 'https://api.telegram.org/bot';
    private const MAX_DOCUMENT_BYTES = 52428800; // 50 MB Telegram Bot API limit

    public static function maskToken(string $token): string
    {
        $t = trim($token);
        if ($t === '') {
            return '';
        }
        $len = strlen($t);
        if ($len <= 10) {
            return str_repeat('*', $len);
        }
        return substr($t, 0, 6) . str_repeat('*', max(4, $len - 10)) . substr($t, -4);
    }

    public static function checkBotHealth(PDO $pdo, array $bot): array
    {
        $model = new TelegramBotModel($pdo);
        $botId = (int)$bot['id'];
        $token = trim((string)($bot['bot_token'] ?? ''));

        if ($token === '') {
            $msg = 'Token bot belum diisi.';
            $model->updateHealth($botId, 'ERROR', $msg);
            $model->appendLog($botId, 'HEALTH_CHECK', 'ERROR', $msg);
            return ['ok' => false, 'status' => 'ERROR', 'message' => $msg];
        }

        $res = self::apiGet($token, 'getMe');
        if (!$res['ok']) {
            $msg = $res['error'] ?: 'Gagal menghubungi API Telegram.';
            $model->updateHealth($botId, 'ERROR', $msg);
            $model->appendLog($botId, 'HEALTH_CHECK', 'ERROR', $msg);
            return ['ok' => false, 'status' => 'ERROR', 'message' => $msg];
        }

        $info = $res['result'] ?? [];
        $username = (string)($info['username'] ?? '');
        $firstName = (string)($info['first_name'] ?? '');
        $msg = 'Aktif & normal' . ($username !== '' ? ' (@' . $username . ')' : '') . ($firstName !== '' ? ' — ' . $firstName : '');

        $model->updateHealth($botId, 'OK', $msg, $username);
        $model->appendLog($botId, 'HEALTH_CHECK', 'OK', $msg);

        return [
            'ok'       => true,
            'status'   => 'OK',
            'username' => $username,
            'message'  => $msg,
        ];
    }

    public static function discoverChats(string $token): array
    {
        $cleanToken = trim($token);
        if ($cleanToken === '') {
            return ['ok' => false, 'message' => 'Token bot wajib diisi.', 'chats' => []];
        }

        $res = self::apiGet($cleanToken, 'getUpdates?limit=30');
        if (!$res['ok']) {
            return ['ok' => false, 'message' => $res['error'] ?: 'Gagal membaca update dari Telegram.', 'chats' => []];
        }

        $chats = [];
        foreach (($res['result'] ?? []) as $upd) {
            $msg = $upd['message'] ?? $upd['channel_post'] ?? $upd['my_chat_member'] ?? null;
            if (!is_array($msg) || empty($msg['chat']['id'])) {
                continue;
            }
            $chat = $msg['chat'];
            $cid = (string)$chat['id'];
            if (isset($chats[$cid])) {
                continue;
            }
            $title = trim((string)($chat['title'] ?? ''));
            if ($title === '') {
                $title = trim(((string)($chat['first_name'] ?? '')) . ' ' . ((string)($chat['last_name'] ?? '')));
            }
            $uname = (string)($chat['username'] ?? '');
            $chats[$cid] = [
                'chat_id'  => $cid,
                'type'     => (string)($chat['type'] ?? 'private'),
                'label'    => $title !== '' ? $title : ($uname !== '' ? '@' . $uname : $cid),
                'username' => $uname,
            ];
        }

        return [
            'ok'      => true,
            'message' => empty($chats)
                ? 'Belum ada pesan masuk ke bot. Kirim /start ke bot Anda di Telegram lalu coba lagi.'
                : 'Ditemukan ' . count($chats) . ' chat.',
            'chats'   => array_values($chats),
        ];
    }

    public static function sendOrderRecap(PDO $pdo, array $bot, bool $markDateToday = true): array
    {
        $model = new TelegramBotModel($pdo);
        $botId = (int)$bot['id'];
        $token = trim((string)($bot['bot_token'] ?? ''));
        $chatId = trim((string)($bot['chat_id'] ?? ''));

        if ($token === '' || $chatId === '') {
            $msg = 'Token bot atau Chat ID belum dikonfigurasi.';
            $model->updateRunResult($botId, 'FAILED', $msg, false);
            $model->appendLog($botId, 'ORDER_RECAP', 'ERROR', $msg);
            return ['ok' => false, 'message' => $msg];
        }

        $recap = OrderRecapService::buildUnresolvedOrdersSummary($pdo);
        $send = self::sendTextMessage($token, $chatId, $recap['message'], 'HTML');

        if (!$send['ok']) {
            $errMsg = 'Gagal kirim rekap pesanan: ' . ($send['error'] ?: 'Unknown error');
            $model->updateRunResult($botId, 'FAILED', $errMsg, false);
            $model->appendLog($botId, 'ORDER_RECAP', 'ERROR', $errMsg);
            return ['ok' => false, 'message' => $errMsg];
        }

        $okMsg = 'Rekap terkirim (' . $recap['total_unresolved'] . ' pesanan belum selesai).';
        $model->updateRunResult($botId, 'SUCCESS', $okMsg, $markDateToday);
        $model->updateHealth($botId, 'OK', 'Terakhir kirim rekap berhasil');
        $model->appendLog($botId, 'ORDER_RECAP', 'OK', $okMsg);

        return ['ok' => true, 'message' => $okMsg, 'recap' => $recap];
    }

    public static function sendDatabaseBackup(
        PDO $pdo,
        array $bot,
        array $dbConfig,
        string $backupDir = '',
        int $retentionDays = 7,
        bool $markDateToday = true
    ): array {
        $model = new TelegramBotModel($pdo);
        $botId = (int)$bot['id'];
        $token = trim((string)($bot['bot_token'] ?? ''));
        $chatId = trim((string)($bot['chat_id'] ?? ''));

        if ($token === '' || $chatId === '') {
            $msg = 'Token bot atau Chat ID belum dikonfigurasi.';
            $model->updateRunResult($botId, 'FAILED', $msg, false);
            $model->appendLog($botId, 'DB_BACKUP', 'ERROR', $msg);
            return ['ok' => false, 'message' => $msg];
        }

        $dbName = (string)($dbConfig['database'] ?? 'bouquetstore_db');
        $isPersistent = $backupDir !== '' && (is_dir($backupDir) || @mkdir($backupDir, 0775, true));
        $targetDir = $isPersistent ? rtrim($backupDir, '/\\') : sys_get_temp_dir();

        $stamp = date('Y-m-d_H-i-s');
        $safeDb = preg_replace('/[^a-zA-Z0-9_-]/', '_', $dbName) ?: 'database';
        $sqlPath = $targetDir . DIRECTORY_SEPARATOR . "{$safeDb}_{$stamp}.sql";
        $gzPath = $sqlPath . '.gz';

        try {
            $dumped = self::dumpMysqlViaCli($dbConfig, $sqlPath);
            if (!$dumped) {
                self::dumpViaPdo($pdo, $dbName, $sqlPath);
            }

            if (!is_file($sqlPath) || filesize($sqlPath) === 0) {
                throw new \RuntimeException('File dump SQL kosong.');
            }

            self::gzipFile($sqlPath, $gzPath);
            @unlink($sqlPath);

            $bytes = (int)@filesize($gzPath);
            if ($bytes <= 0) {
                throw new \RuntimeException('Gagal membuat file arsip .sql.gz.');
            }
            if ($bytes > self::MAX_DOCUMENT_BYTES) {
                throw new \RuntimeException('Ukuran backup melebihi batas maksimal 50 MB Telegram.');
            }

            $humanSize = self::formatBytes($bytes);
            $caption = "Backup Database Otomatis - BouquetStore\n"
                . "Database : {$dbName}\n"
                . "Waktu    : " . date('d/m/Y H:i:s') . " WIB\n"
                . "Ukuran   : {$humanSize}\n"
                . 'File     : ' . basename($gzPath);

            $send = self::sendDocumentFile($token, $chatId, $gzPath, $caption);
            if (!$send['ok']) {
                throw new \RuntimeException($send['error'] ?: 'Upload ke Telegram gagal.');
            }

            if (!$isPersistent) {
                @unlink($gzPath);
            } elseif ($retentionDays > 0) {
                self::pruneOldBackups($targetDir, $safeDb, $retentionDays);
            }

            $okMsg = 'Backup terkirim: ' . basename($gzPath) . " ({$humanSize}).";
            $model->updateRunResult($botId, 'SUCCESS', $okMsg, $markDateToday);
            $model->updateHealth($botId, 'OK', 'Terakhir kirim backup berhasil');
            $model->appendLog($botId, 'DB_BACKUP', 'OK', $okMsg);

            return ['ok' => true, 'message' => $okMsg];
        } catch (Throwable $e) {
            @unlink($sqlPath);
            if (!$isPersistent) {
                @unlink($gzPath);
            }
            $errMsg = 'Backup gagal: ' . $e->getMessage();
            $model->updateRunResult($botId, 'FAILED', $errMsg, false);
            $model->appendLog($botId, 'DB_BACKUP', 'ERROR', $errMsg);
            return ['ok' => false, 'message' => $errMsg];
        }
    }

    public static function sendTextMessage(string $token, string $chatId, string $text, string $parseMode = 'HTML'): array
    {
        return self::apiPost($token, 'sendMessage', [
            'chat_id'                  => $chatId,
            'text'                     => $text,
            'parse_mode'               => $parseMode,
            'disable_web_page_preview' => 'true',
        ]);
    }

    public static function sendDocumentFile(string $token, string $chatId, string $filePath, string $caption = ''): array
    {
        if (!is_file($filePath)) {
            return ['ok' => false, 'error' => 'File backup tidak ditemukan.'];
        }
        return self::apiPost($token, 'sendDocument', [
            'chat_id'  => $chatId,
            'document' => new CURLFile($filePath, 'application/gzip', basename($filePath)),
            'caption'  => $caption,
        ], true);
    }

    private static function apiGet(string $token, string $endpoint): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'Ekstensi PHP cURL tidak tersedia.'];
        }
        $ch = curl_init(self::API_BASE . $token . '/' . ltrim($endpoint, '/'));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        return self::parseTelegramResponse($raw, $httpCode, $curlErr);
    }

    private static function apiPost(string $token, string $endpoint, array $fields, bool $multipart = false): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'Ekstensi PHP cURL tidak tersedia.'];
        }
        $ch = curl_init(self::API_BASE . $token . '/' . ltrim($endpoint, '/'));
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_POSTFIELDS     => $multipart ? $fields : http_build_query($fields),
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        return self::parseTelegramResponse($raw, $httpCode, $curlErr);
    }

    private static function parseTelegramResponse(string|bool $raw, int $httpCode, string $curlErr): array
    {
        if ($raw === false) {
            return ['ok' => false, 'error' => $curlErr !== '' ? $curlErr : 'Koneksi ke Telegram gagal.'];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'error' => "Respon Telegram tidak valid (HTTP {$httpCode})."];
        }
        if ($httpCode !== 200 || empty($decoded['ok'])) {
            $desc = (string)($decoded['description'] ?? "HTTP {$httpCode}");
            return ['ok' => false, 'error' => $desc];
        }
        return ['ok' => true, 'result' => $decoded['result'] ?? []];
    }

    private static function dumpMysqlViaCli(array $dbConfig, string $outSqlPath): bool
    {
        if (!function_exists('proc_open')) {
            return false;
        }
        $driver = (string)($dbConfig['driver'] ?? 'mysql');
        if ($driver !== 'mysql') {
            return false;
        }

        $bin = null;
        foreach (['mariadb-dump', 'mysqldump'] as $candidate) {
            $checkCmd = DIRECTORY_SEPARATOR === '\\' ? "where {$candidate} 2>NUL" : "command -v {$candidate} 2>/dev/null";
            $found = trim((string)@shell_exec($checkCmd));
            if ($found !== '') {
                $bin = $candidate;
                break;
            }
        }
        if ($bin === null) {
            return false;
        }

        $host = (string)($dbConfig['host'] ?? '127.0.0.1');
        $port = (int)($dbConfig['port'] ?? 3306);
        $user = (string)($dbConfig['username'] ?? 'root');
        $pass = (string)($dbConfig['password'] ?? '');
        $dbName = (string)($dbConfig['database'] ?? 'bouquetstore_db');

        $cmd = sprintf(
            '%s -h %s -P %d -u %s --single-transaction --quick --no-tablespaces %s',
            $bin,
            escapeshellarg($host),
            $port,
            escapeshellarg($user),
            escapeshellarg($dbName)
        );

        $env = $_ENV;
        $env['MYSQL_PWD'] = $pass;

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', $outSqlPath, 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = @proc_open($cmd, $descriptors, $pipes, null, $env);
        if (!is_resource($proc)) {
            return false;
        }
        fclose($pipes[0]);
        stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($proc);

        return $exitCode === 0 && is_file($outSqlPath) && filesize($outSqlPath) > 0;
    }

    private static function dumpViaPdo(PDO $pdo, string $dbName, string $outSqlPath): void
    {
        $fh = fopen($outSqlPath, 'wb');
        if ($fh === false) {
            throw new \RuntimeException('Tidak dapat menulis file dump SQL.');
        }

        try {
            fwrite($fh, "-- BouquetStore SQL Backup\n-- Database: {$dbName}\n-- Generated: " . date('c') . "\n\n");
            fwrite($fh, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $tName = str_replace('`', '``', (string)$table);
                $createRow = $pdo->query("SHOW CREATE TABLE `{$tName}`")->fetch(PDO::FETCH_NUM);
                $createSql = (string)($createRow[1] ?? '');
                fwrite($fh, "DROP TABLE IF EXISTS `{$tName}`;\n{$createSql};\n\n");

                $rows = $pdo->query("SELECT * FROM `{$tName}`");
                while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                    $cols = array_map(static fn($c) => '`' . str_replace('`', '``', (string)$c) . '`', array_keys($row));
                    $vals = array_map(static function ($v) use ($pdo): string {
                        if ($v === null) {
                            return 'NULL';
                        }
                        if (is_int($v) || is_float($v)) {
                            return (string)$v;
                        }
                        return $pdo->quote((string)$v);
                    }, array_values($row));

                    fwrite($fh, 'INSERT INTO `' . $tName . '` (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ");\n");
                }
                fwrite($fh, "\n");
            }

            fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($fh);
        }
    }

    private static function gzipFile(string $srcPath, string $destPath): void
    {
        $in = fopen($srcPath, 'rb');
        $out = gzopen($destPath, 'wb9');
        if ($in === false || $out === false) {
            if (is_resource($in)) {
                fclose($in);
            }
            if (is_resource($out)) {
                gzclose($out);
            }
            throw new \RuntimeException('Gagal membuka stream kompresi gzip.');
        }

        while (!feof($in)) {
            $chunk = fread($in, 524288);
            if ($chunk !== false && $chunk !== '') {
                gzwrite($out, $chunk);
            }
        }
        fclose($in);
        gzclose($out);
    }

    private static function pruneOldBackups(string $dir, string $prefix, int $retentionDays): void
    {
        $cutoff = time() - ($retentionDays * 86400);
        foreach (glob($dir . DIRECTORY_SEPARATOR . "{$prefix}_*.sql.gz") ?: [] as $file) {
            $mtime = @filemtime($file);
            if ($mtime !== false && $mtime < $cutoff) {
                @unlink($file);
            }
        }
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }
}
