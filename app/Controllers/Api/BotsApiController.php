<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Models\TelegramBotModel;
use App\Services\SchemaMigrator;
use App\Services\TelegramBotService;

final class BotsApiController extends Controller
{
    private function sanitizeBotRow(array $row): array
    {
        $token = (string)($row['bot_token'] ?? '');
        return [
            'id'              => (int)$row['id'],
            'name'            => (string)$row['name'],
            'bot_username'    => (string)($row['bot_username'] ?? ''),
            'purpose'         => (string)$row['purpose'],
            'has_token'       => $token !== '',
            'token_masked'    => TelegramBotService::maskToken($token),
            'chat_id'         => (string)($row['chat_id'] ?? ''),
            'send_time'       => (string)($row['send_time'] ?? '08:00'),
            'is_active'       => (int)($row['is_active'] ?? 1) === 1,
            'last_status'     => (string)($row['last_status'] ?? 'UNKNOWN'),
            'last_health_at'  => $row['last_health_at'] ?? null,
            'last_health_msg' => $row['last_health_msg'] ?? null,
            'last_run_at'     => $row['last_run_at'] ?? null,
            'last_run_date'   => $row['last_run_date'] ?? null,
            'last_run_status' => $row['last_run_status'] ?? null,
            'last_run_message'=> $row['last_run_message'] ?? null,
        ];
    }

    public function index(Request $request): void
    {
        $pdo = Database::pdo();
        SchemaMigrator::ensureUpToDate($pdo);
        $model = new TelegramBotModel($pdo);

        $bots = array_map([$this, 'sanitizeBotRow'], $model->allBots());
        $logs = $model->recentLogs(30);

        $this->json([
            'ok'   => true,
            'bots' => $bots,
            'logs' => $logs,
        ]);
    }

    public function store(Request $request): void
    {
        $pdo = Database::pdo();
        SchemaMigrator::ensureUpToDate($pdo);
        $model = new TelegramBotModel($pdo);

        $id = (int)$request->input('id', 0);
        $name = trim((string)$request->input('name', ''));
        $token = trim((string)$request->input('bot_token', ''));
        $purpose = (string)$request->input('purpose', 'ORDER_RECAP');
        $sendTime = trim((string)$request->input('send_time', ''));

        if ($name === '') {
            $this->json(['ok' => false, 'message' => 'Nama bot wajib diisi.'], 422);
            return;
        }
        if ($id === 0 && $token === '') {
            $this->json(['ok' => false, 'message' => 'Token bot Telegram wajib diisi saat menambah bot baru.'], 422);
            return;
        }
        if ($sendTime !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $sendTime)) {
            $this->json(['ok' => false, 'message' => 'Format jam pengiriman harus HH:MM (contoh: 08:00 atau 02:00).'], 422);
            return;
        }

        $savedId = $model->saveBot([
            'id'           => $id,
            'name'         => $name,
            'bot_username' => (string)$request->input('bot_username', ''),
            'purpose'      => $purpose,
            'bot_token'    => $token,
            'chat_id'      => (string)$request->input('chat_id', ''),
            'send_time'    => $sendTime,
            'is_active'    => (bool)$request->input('is_active', true),
        ]);

        if ($savedId <= 0) {
            $this->json(['ok' => false, 'message' => 'Bot tidak ditemukan.'], 404);
            return;
        }

        $bot = $model->findById($savedId);
        $health = null;
        if ($bot !== null && !empty($bot['bot_token']) && !empty($bot['is_active'])) {
            $health = TelegramBotService::checkBotHealth($pdo, $bot);
            $bot = $model->findById($savedId);
        }

        $this->json([
            'ok'      => true,
            'message' => 'Konfigurasi bot berhasil disimpan.',
            'bot'     => $bot ? $this->sanitizeBotRow($bot) : null,
            'health'  => $health,
        ]);
    }

    public function destroy(Request $request): void
    {
        $pdo = Database::pdo();
        SchemaMigrator::ensureUpToDate($pdo);
        $id = (int)$request->param('id', 0);
        if ($id <= 0) {
            $this->json(['ok' => false, 'message' => 'ID bot tidak valid.'], 422);
            return;
        }

        $affected = (new TelegramBotModel($pdo))->deleteBot($id);
        if ($affected === 0) {
            $this->json(['ok' => false, 'message' => 'Bot tidak ditemukan.'], 404);
            return;
        }
        $this->json(['ok' => true, 'message' => 'Bot dihapus.']);
    }

    public function checkHealth(Request $request): void
    {
        $pdo = Database::pdo();
        SchemaMigrator::ensureUpToDate($pdo);
        $id = (int)$request->param('id', 0);
        $model = new TelegramBotModel($pdo);
        $bot = $model->findById($id);
        if ($bot === null) {
            $this->json(['ok' => false, 'message' => 'Bot tidak ditemukan.'], 404);
            return;
        }

        $res = TelegramBotService::checkBotHealth($pdo, $bot);
        $updated = $model->findById($id);
        $this->json([
            'ok'      => $res['ok'],
            'message' => $res['message'],
            'bot'     => $updated ? $this->sanitizeBotRow($updated) : null,
        ], $res['ok'] ? 200 : 502);
    }

    public function checkAll(Request $request): void
    {
        $pdo = Database::pdo();
        SchemaMigrator::ensureUpToDate($pdo);
        $model = new TelegramBotModel($pdo);
        $bots = $model->allBots();

        $results = [];
        foreach ($bots as $bot) {
            if ((int)$bot['is_active'] !== 1) {
                $model->updateHealth((int)$bot['id'], 'INACTIVE', 'Bot dinonaktifkan');
                continue;
            }
            $results[(int)$bot['id']] = TelegramBotService::checkBotHealth($pdo, $bot);
        }

        $this->json([
            'ok'      => true,
            'message' => 'Pemeriksaan status semua bot selesai.',
            'results' => $results,
            'bots'    => array_map([$this, 'sanitizeBotRow'], $model->allBots()),
            'logs'    => $model->recentLogs(30),
        ]);
    }

    public function runNow(Request $request): void
    {
        $pdo = Database::pdo();
        SchemaMigrator::ensureUpToDate($pdo);
        $id = (int)$request->param('id', 0);
        $model = new TelegramBotModel($pdo);
        $bot = $model->findById($id);
        if ($bot === null) {
            $this->json(['ok' => false, 'message' => 'Bot tidak ditemukan.'], 404);
            return;
        }

        if (($bot['purpose'] ?? '') === 'DB_BACKUP') {
            $dbConfig = require dirname(__DIR__, 3) . '/config/database.php';
            $res = TelegramBotService::sendDatabaseBackup($pdo, $bot, $dbConfig, '', 7, false);
        } else {
            $res = TelegramBotService::sendOrderRecap($pdo, $bot, false);
        }

        $updated = $model->findById($id);
        $this->json([
            'ok'      => $res['ok'],
            'message' => $res['message'],
            'bot'     => $updated ? $this->sanitizeBotRow($updated) : null,
        ], $res['ok'] ? 200 : 502);
    }

    public function discoverChats(Request $request): void
    {
        $pdo = Database::pdo();
        SchemaMigrator::ensureUpToDate($pdo);
        $token = trim((string)$request->input('bot_token', ''));
        $botId = (int)$request->input('bot_id', 0);

        if ($token === '' && $botId > 0) {
            $bot = (new TelegramBotModel($pdo))->findById($botId);
            $token = (string)($bot['bot_token'] ?? '');
        }

        $res = TelegramBotService::discoverChats($token);
        $this->json($res, $res['ok'] ? 200 : 422);
    }
}
