<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class TelegramBotModel extends Model
{
    protected string $table = 'telegram_bots';

    public function allBots(): array
    {
        return $this->fetchAll('SELECT * FROM telegram_bots ORDER BY id ASC');
    }

    public function activeBots(): array
    {
        return $this->fetchAll('SELECT * FROM telegram_bots WHERE is_active = 1 ORDER BY id ASC');
    }

    public function findById(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM telegram_bots WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function saveBot(array $data): int
    {
        $id = (int)($data['id'] ?? 0);
        $name = mb_substr(trim((string)($data['name'] ?? '')), 0, 120);
        $username = ltrim(mb_substr(trim((string)($data['bot_username'] ?? '')), 0, 100), '@');
        $purpose = ($data['purpose'] ?? '') === 'DB_BACKUP' ? 'DB_BACKUP' : 'ORDER_RECAP';
        $token = trim((string)($data['bot_token'] ?? ''));
        $chatId = mb_substr(trim((string)($data['chat_id'] ?? '')), 0, 80);
        $sendTime = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)($data['send_time'] ?? ''))
            ? (string)$data['send_time']
            : ($purpose === 'DB_BACKUP' ? '02:00' : '08:00');
        $isActive = !empty($data['is_active']) ? 1 : 0;

        if ($id > 0) {
            $existing = $this->findById($id);
            if ($existing === null) {
                return 0;
            }
            $finalToken = $token !== '' ? $token : (string)$existing['bot_token'];
            $timeChanged = ((string)($existing['send_time'] ?? '') !== $sendTime);
            $this->execute(
                'UPDATE telegram_bots SET
                    name = :name,
                    bot_username = :username,
                    purpose = :purpose,
                    bot_token = :token,
                    chat_id = :chat_id,
                    send_time = :send_time,
                    is_active = :active'
                . ($timeChanged ? ', last_run_date = NULL' : '') .
                ' WHERE id = :id',
                [
                    'name'      => $name,
                    'username'  => $username,
                    'purpose'   => $purpose,
                    'token'     => $finalToken,
                    'chat_id'   => $chatId,
                    'send_time' => $sendTime,
                    'active'    => $isActive,
                    'id'        => $id,
                ]
            );
            return $id;
        }

        $this->execute(
            'INSERT INTO telegram_bots (name, bot_username, purpose, bot_token, chat_id, send_time, is_active, last_status)
             VALUES (:name, :username, :purpose, :token, :chat_id, :send_time, :active, :status)',
            [
                'name'      => $name,
                'username'  => $username,
                'purpose'   => $purpose,
                'token'     => $token,
                'chat_id'   => $chatId,
                'send_time' => $sendTime,
                'active'    => $isActive,
                'status'    => $isActive ? 'UNKNOWN' : 'INACTIVE',
            ]
        );
        return (int)$this->db->lastInsertId();
    }

    public function deleteBot(int $id): int
    {
        return $this->execute('DELETE FROM telegram_bots WHERE id = :id', ['id' => $id]);
    }

    public function updateHealth(int $id, string $status, string $message, ?string $discoveredUsername = null): void
    {
        $sql = 'UPDATE telegram_bots SET last_status = :status, last_health_at = :at, last_health_msg = :msg';
        $params = [
            'status' => mb_substr($status, 0, 30),
            'at'     => date('Y-m-d H:i:s'),
            'msg'    => mb_substr($message, 0, 255),
            'id'     => $id,
        ];
        if ($discoveredUsername !== null && $discoveredUsername !== '') {
            $sql .= ', bot_username = :uname';
            $params['uname'] = ltrim(mb_substr($discoveredUsername, 0, 100), '@');
        }
        $sql .= ' WHERE id = :id';
        $this->execute($sql, $params);
    }

    public function updateRunResult(int $id, string $status, string $message, bool $markDateToday = true): void
    {
        $sql = 'UPDATE telegram_bots SET last_run_at = :at, last_run_status = :status, last_run_message = :msg';
        $params = [
            'at'     => date('Y-m-d H:i:s'),
            'status' => mb_substr($status, 0, 30),
            'msg'    => $message,
            'id'     => $id,
        ];
        if ($markDateToday) {
            $sql .= ', last_run_date = :rdate';
            $params['rdate'] = date('Y-m-d');
        }
        $sql .= ' WHERE id = :id';
        $this->execute($sql, $params);
    }

    public function appendLog(int $botId, string $eventType, string $status, string $message): void
    {
        $this->execute(
            'INSERT INTO telegram_bot_logs (bot_id, event_type, status, message) VALUES (:bid, :ev, :st, :msg)',
            [
                'bid' => $botId,
                'ev'  => mb_substr($eventType, 0, 30),
                'st'  => mb_substr($status, 0, 20),
                'msg' => $message,
            ]
        );
        // Keep logs bounded (keep latest 200 rows)
        $this->execute(
            'DELETE FROM telegram_bot_logs WHERE id NOT IN (SELECT id FROM (SELECT id FROM telegram_bot_logs ORDER BY id DESC LIMIT 200) t)'
        );
    }

    public function recentLogs(int $limit = 30): array
    {
        $lim = max(1, min(100, $limit));
        $stmt = $this->db->prepare(
            "SELECT l.*, b.name AS bot_name, b.bot_username, b.purpose
             FROM telegram_bot_logs l
             JOIN telegram_bots b ON b.id = l.bot_id
             ORDER BY l.id DESC
             LIMIT {$lim}"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
