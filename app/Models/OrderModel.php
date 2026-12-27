<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Services\InventoryService;
use Throwable;

final class OrderModel extends Model
{
    protected string $table = 'orders';

    public function paginateOrders(?string $status = null, ?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $where = ['1=1'];
        $params = [];
        if ($status !== null && $status !== '' && $status !== 'ALL') {
            $where[] = 'dp_status = :status';
            $params['status'] = $status;
        }
        if ($search !== null && trim($search) !== '') {
            $where[] = "(order_code LIKE :q1 ESCAPE '\\' OR customer_name LIKE :q2 ESCAPE '\\')";
            $like = $this->escapeLike($search);
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        $w = implode(' AND ', $where);
        return $this->paginate(
            "SELECT * FROM orders WHERE {$w} ORDER BY id DESC",
            "SELECT COUNT(*) AS total FROM orders WHERE {$w}",
            $params,
            $page,
            $perPage
        );
    }

    public function createOrderWithInventory(array $orderData, array $cartItems): array
    {
        $invService = new InventoryService();
        $check = $invService->validateStockForCart($cartItems);
        if (!$check['ok']) {
            return ['ok' => false, 'shortages' => $check['shortages']];
        }

        $this->db->beginTransaction();
        try {
            $this->execute(
                'INSERT INTO orders (
                    order_code, customer_id, customer_name, customer_wa,
                    fulfillment_type, delivery_address, schedule_at,
                    voucher_code, subtotal_amount, discount_amount,
                    total_amount, dp_paid, remaining_amount, dp_status,
                    proof_file_path, stock_deducted
                ) VALUES (
                    :order_code, :customer_id, :customer_name, :customer_wa,
                    :fulfillment_type, :delivery_address, :schedule_at,
                    :voucher_code, :subtotal_amount, :discount_amount,
                    :total_amount, :dp_paid, :remaining_amount, :dp_status,
                    :proof_file_path, 1
                )',
                [
                    'order_code'       => $orderData['order_code'],
                    'customer_id'      => $orderData['customer_id'] ?? null,
                    'customer_name'    => $orderData['customer_name'],
                    'customer_wa'      => $orderData['customer_wa'],
                    'fulfillment_type' => $orderData['fulfillment_type'] ?? 'Ambil di Toko',
                    'delivery_address' => $orderData['delivery_address'] ?? null,
                    'schedule_at'      => $orderData['schedule_at'],
                    'voucher_code'     => $orderData['voucher_code'] ?? null,
                    'subtotal_amount'  => (float)($orderData['subtotal_amount'] ?? $orderData['total_amount']),
                    'discount_amount'  => (float)($orderData['discount_amount'] ?? 0),
                    'total_amount'     => (float)$orderData['total_amount'],
                    'dp_paid'          => (float)$orderData['dp_paid'],
                    'remaining_amount' => (float)$orderData['remaining_amount'],
                    'dp_status'        => $orderData['dp_status'] ?? 'Menunggu Verifikasi DP',
                    'proof_file_path'  => $orderData['proof_file_path'] ?? null,
                ]
            );
            $orderId = (int)$this->db->lastInsertId();

            foreach ($cartItems as $item) {
                $qty = max(1, (int)($item['qty'] ?? 1));
                $unitPrice = (float)($item['unit_price'] ?? 0);
                $this->execute(
                    'INSERT INTO order_items (order_id, item_mode, product_code, item_name, qty, unit_price, subtotal, details_text, custom_components_json)
                     VALUES (:order_id, :item_mode, :product_code, :item_name, :qty, :unit_price, :subtotal, :details_text, :components)',
                    [
                        'order_id'     => $orderId,
                        'item_mode'    => strtoupper((string)($item['mode'] ?? 'READY')),
                        'product_code' => $item['product_code'] ?? null,
                        'item_name'    => $item['name'] ?? '',
                        'qty'          => $qty,
                        'unit_price'   => $unitPrice,
                        'subtotal'     => $unitPrice * $qty,
                        'details_text' => $item['details_text'] ?? '',
                        'components'   => !empty($item['components']) ? json_encode($item['components'], JSON_UNESCAPED_UNICODE) : null,
                    ]
                );
            }

            $deducted = $invService->deductForOrder($orderData['order_code'], $orderData['customer_name'], $cartItems);
            $this->db->commit();

            return [
                'ok'       => true,
                'order_id' => $orderId,
                'deducted' => $deducted,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateStatus(string $orderCode, string $status, ?float $dpPaid = null, ?float $remaining = null): int
    {
        if ($dpPaid !== null && $remaining !== null) {
            return $this->execute(
                'UPDATE orders SET dp_status = :status, dp_paid = :dp_paid, remaining_amount = :remaining WHERE order_code = :code',
                ['status' => $status, 'dp_paid' => $dpPaid, 'remaining' => $remaining, 'code' => $orderCode]
            );
        }
        return $this->execute('UPDATE orders SET dp_status = :status WHERE order_code = :code', [
            'status' => $status,
            'code'   => $orderCode,
        ]);
    }

    public function cancelOrderWithInventory(string $orderCode): array
    {
        $this->db->beginTransaction();
        try {
            $order = $this->fetchOne(
                'SELECT * FROM orders WHERE order_code = :code LIMIT 1 FOR UPDATE',
                ['code' => $orderCode]
            );
            if (!$order) {
                $this->db->rollBack();
                return ['ok' => false, 'status_code' => 404, 'message' => 'Order tidak ditemukan.'];
            }
            if ((string)($order['dp_status'] ?? '') === 'Dibatalkan') {
                $this->db->rollBack();
                return ['ok' => false, 'status_code' => 409, 'message' => 'Pesanan ini sudah dibatalkan sebelumnya.'];
            }

            $restored = [];
            if ((int)($order['stock_deducted'] ?? 0) === 1) {
                $restored = (new InventoryService())->restoreForOrder(
                    $orderCode,
                    (string)($order['customer_name'] ?? 'Pelanggan')
                );
            }

            $this->execute(
                "UPDATE orders SET dp_status = 'Dibatalkan', dp_paid = 0, remaining_amount = 0, stock_deducted = 0 WHERE order_code = :code",
                ['code' => $orderCode]
            );

            $this->db->commit();
            return ['ok' => true, 'restored' => $restored];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
