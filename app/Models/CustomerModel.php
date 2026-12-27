<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class CustomerModel extends Model
{
    protected string $table = 'customers';

    public static function normalizeWaIntl(string $wa): string
    {
        $digits = preg_replace('/\D+/', '', $wa) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }
        return $digits;
    }

    /**
     * Find an existing customer by exact or normalized WhatsApp number (08... / 628... / +628...),
     * accumulate loyalty points, optionally record an occasion, and return the customer ID.
     */
    public function syncFromOrder(
        string $name,
        string $wa,
        int $earnedPts,
        ?string $occLabel = null,
        ?string $occDate = null
    ): int {
        $pdo = \App\Core\Database::pdo();
        $cust = null;

        $exactStmt = $pdo->prepare('SELECT id, whatsapp_number, loyalty_points FROM customers WHERE whatsapp_number = :wa LIMIT 1');
        $exactStmt->execute(['wa' => $wa]);
        $cust = $exactStmt->fetch() ?: null;

        if (!$cust) {
            $normInput = self::normalizeWaIntl($wa);
            if ($normInput !== '') {
                $allRows = $pdo->query('SELECT id, whatsapp_number, loyalty_points FROM customers ORDER BY id ASC')->fetchAll();
                foreach ($allRows as $row) {
                    if (self::normalizeWaIntl((string)$row['whatsapp_number']) === $normInput) {
                        $cust = $row;
                        break;
                    }
                }
            }
        }

        if (!$cust) {
            $insC = $pdo->prepare('INSERT INTO customers (name, whatsapp_number, loyalty_points) VALUES (:n, :w, :p)');
            $insC->execute(['n' => $name, 'w' => $wa, 'p' => $earnedPts]);
            $custId = (int)$pdo->lastInsertId();
        } else {
            $custId = (int)$cust['id'];
            $updC = $pdo->prepare('UPDATE customers SET name = :n, loyalty_points = loyalty_points + :p WHERE id = :id');
            $updC->execute(['n' => $name, 'p' => $earnedPts, 'id' => $custId]);
        }

        $cleanLabel = mb_substr(trim((string)$occLabel), 0, 150);
        $cleanDate = trim((string)$occDate);
        if ($cleanLabel !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $cleanDate)) {
            $insO = $pdo->prepare('INSERT INTO customer_occasions (customer_id, label, occasion_date) VALUES (:cid, :lbl, :dt)');
            $insO->execute(['cid' => $custId, 'lbl' => $cleanLabel, 'dt' => $cleanDate]);
        }

        return $custId;
    }

    public function paginateAll(?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $where = '1=1';
        $params = [];
        if ($search !== null && trim($search) !== '') {
            $where = "(name LIKE :q1 ESCAPE '\\' OR whatsapp_number LIKE :q2 ESCAPE '\\')";
            $like = $this->escapeLike($search);
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        return $this->paginate(
            "SELECT * FROM customers WHERE {$where} ORDER BY id DESC",
            "SELECT COUNT(*) AS total FROM customers WHERE {$where}",
            $params,
            $page,
            $perPage
        );
    }
}
