<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

final class OrderRecapService
{
    public static function buildUnresolvedOrdersSummary(PDO $pdo): array
    {
        $storeRow = $pdo->query('SELECT store_name FROM store_settings WHERE id = 1')->fetch();
        $storeName = trim((string)($storeRow['store_name'] ?? '')) ?: 'BouquetStore';

        $orders = $pdo->query(
            "SELECT * FROM orders
             WHERE dp_status NOT IN ('Lunas', 'Selesai', 'Dibatalkan')
             ORDER BY schedule_at ASC, id ASC"
        )->fetchAll();

        $totalCount = count($orders);
        $waitingCount = 0;
        $productionCount = 0;
        $totalAmount = 0.0;
        $totalRemaining = 0.0;

        $orderIds = array_map(static fn(array $o): int => (int)$o['id'], $orders);
        $itemsByOrder = [];
        if (!empty($orderIds)) {
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
            $stmt = $pdo->prepare("SELECT order_id, item_mode, item_name, qty FROM order_items WHERE order_id IN ({$placeholders}) ORDER BY id ASC");
            $stmt->execute($orderIds);
            foreach ($stmt->fetchAll() as $it) {
                $itemsByOrder[(int)$it['order_id']][] = $it;
            }
        }

        foreach ($orders as $o) {
            $status = (string)($o['dp_status'] ?? '');
            if (stripos($status, 'Menunggu') !== false) {
                $waitingCount++;
            } else {
                $productionCount++;
            }
            $totalAmount += (float)($o['total_amount'] ?? 0);
            $totalRemaining += (float)($o['remaining_amount'] ?? 0);
        }

        $nowLabel = date('d/m/Y H:i') . ' WIB';
        $lines = [
            '<b>Rekap Harian Pesanan Belum Selesai</b>',
            '<b>Toko:</b> ' . self::esc($storeName),
            '<b>Waktu:</b> ' . self::esc($nowLabel),
            '',
            '<b>Ringkasan:</b>',
            '• Total Belum Selesai: <b>' . $totalCount . ' pesanan</b>',
            '• Menunggu Verifikasi DP/Lunas: <b>' . $waitingCount . '</b>',
            '• Proses / DP Terverifikasi: <b>' . $productionCount . '</b>',
            '• Total Nilai Order: <b>Rp ' . number_format($totalAmount, 0, ',', '.') . '</b>',
            '• Total Sisa Tagihan: <b>Rp ' . number_format($totalRemaining, 0, ',', '.') . '</b>',
        ];

        if ($totalCount === 0) {
            $lines[] = '';
            $lines[] = 'Semua pesanan sudah terselesaikan/lunas.';
        } else {
            $lines[] = '';
            $lines[] = '<b>Daftar Pesanan:</b>';

            $shown = 0;
            foreach ($orders as $idx => $o) {
                $oid = (int)$o['id'];
                $itemParts = [];
                foreach (($itemsByOrder[$oid] ?? []) as $it) {
                    $itemParts[] = self::esc((string)$it['item_name']) . ' x' . (int)$it['qty'];
                }
                $itemsSummary = !empty($itemParts) ? implode(', ', $itemParts) : '-';
                $schedule = substr((string)($o['schedule_at'] ?? ''), 0, 16);

                $entry = sprintf(
                    "%d. <b>%s</b> — %s (%s)\n    Status: <i>%s</i> | Jadwal: %s\n    Item: %s\n    Total: Rp %s | Sisa: Rp %s",
                    $idx + 1,
                    self::esc((string)$o['order_code']),
                    self::esc((string)$o['customer_name']),
                    self::esc((string)$o['customer_wa']),
                    self::esc((string)$o['dp_status']),
                    self::esc($schedule),
                    $itemsSummary,
                    number_format((float)$o['total_amount'], 0, ',', '.'),
                    number_format((float)$o['remaining_amount'], 0, ',', '.')
                );

                $candidate = implode("\n", $lines) . "\n" . $entry;
                if (mb_strlen($candidate, 'UTF-8') > 3750) {
                    $remainingOrders = $totalCount - $shown;
                    $lines[] = "\n<i>...dan {$remainingOrders} pesanan lainnya (cek Panel Admin).</i>";
                    break;
                }
                $lines[] = $entry;
                $shown++;
            }
        }

        return [
            'message'          => implode("\n", $lines),
            'total_unresolved' => $totalCount,
            'waiting_count'    => $waitingCount,
            'production_count' => $productionCount,
            'total_amount'     => $totalAmount,
            'total_remaining'  => $totalRemaining,
        ];
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
