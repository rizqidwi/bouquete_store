<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class VoucherModel extends Model
{
    protected string $table = 'vouchers';

    public function paginateAll(int $page = 1, int $perPage = 10): array
    {
        return $this->paginate(
            'SELECT * FROM vouchers ORDER BY id DESC',
            'SELECT COUNT(*) AS total FROM vouchers',
            [],
            $page,
            $perPage
        );
    }

    public function findByCode(string $code): ?array
    {
        return $this->fetchOne('SELECT * FROM vouchers WHERE UPPER(code) = :code LIMIT 1', [
            'code' => strtoupper(trim($code)),
        ]);
    }

    public function create(array $data): int
    {
        $this->execute(
            'INSERT INTO vouchers (code, title, discount_type, discount_value, min_order_amount, min_item_qty, target_segment, start_at, end_at, is_active)
             VALUES (:code, :title, :discount_type, :discount_value, :min_order_amount, :min_item_qty, :target_segment, :start_at, :end_at, :is_active)',
            [
                'code'             => strtoupper(trim((string)$data['code'])),
                'title'            => trim((string)($data['title'] ?? '')),
                'discount_type'    => $data['discount_type'] ?? 'PERCENT',
                'discount_value'   => (float)($data['discount_value'] ?? 0),
                'min_order_amount' => max(0, (float)($data['min_order_amount'] ?? 0)),
                'min_item_qty'     => max(1, (int)($data['min_item_qty'] ?? 1)),
                'target_segment'   => $data['target_segment'] ?? 'ALL',
                'start_at'         => !empty($data['start_at']) ? (string)$data['start_at'] : null,
                'end_at'           => !empty($data['end_at']) ? (string)$data['end_at'] : null,
                'is_active'        => isset($data['is_active']) ? (int)(bool)$data['is_active'] : 1,
            ]
        );
        return (int)$this->db->lastInsertId();
    }
}
