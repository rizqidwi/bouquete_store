<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\InventoryModel;

final class InventoryService
{
    private InventoryModel $inventory;

    public function __construct(?InventoryModel $inventory = null)
    {
        $this->inventory = $inventory ?? new InventoryModel();
    }

    public function buildCartDemand(array $cartItems): array
    {
        $demands = [];
        foreach ($cartItems as $item) {
            $cQty = max(1, (int)($item['qty'] ?? 1));
            $mode = strtoupper((string)($item['mode'] ?? 'READY'));

            if ($mode === 'READY' && !empty($item['product_code'])) {
                $key = 'CATALOG_PRODUCT::' . $item['product_code'];
                if (!isset($demands[$key])) {
                    $demands[$key] = [
                        'linked_type' => 'CATALOG_PRODUCT',
                        'group_code'  => '',
                        'item_code'   => (string)$item['product_code'],
                        'qty'         => 0,
                    ];
                }
                $demands[$key]['qty'] += $cQty;
            } elseif ($mode === 'CUSTOM' && !empty($item['components']) && is_array($item['components'])) {
                foreach ($item['components'] as $comp) {
                    $gCode = (string)($comp['group_code'] ?? $comp['groupId'] ?? '');
                    $iCode = (string)($comp['item_code'] ?? $comp['itemId'] ?? '');
                    if ($gCode === '' || $iCode === '') {
                        continue;
                    }
                    $key = 'CUSTOM_ITEM:' . $gCode . ':' . $iCode;
                    if (!isset($demands[$key])) {
                        $demands[$key] = [
                            'linked_type' => 'CUSTOM_ITEM',
                            'group_code'  => $gCode,
                            'item_code'   => $iCode,
                            'qty'         => 0,
                        ];
                    }
                    $demands[$key]['qty'] += max(1, (int)($comp['qty'] ?? 1)) * $cQty;
                }
            }
        }
        return array_values($demands);
    }

    public function validateStockForCart(array $cartItems): array
    {
        $demands = $this->buildCartDemand($cartItems);
        $shortages = [];

        foreach ($demands as $d) {
            $stockItem = $this->inventory->findByLink($d['linked_type'], $d['group_code'], $d['item_code']);
            if (!$stockItem) {
                continue;
            }
            $avail = (int)$stockItem['stock'];
            if ($d['qty'] > $avail) {
                $shortages[] = [
                    'sku'       => $stockItem['sku'],
                    'name'      => $stockItem['name'],
                    'unit'      => $stockItem['unit'],
                    'needed'    => $d['qty'],
                    'available' => $avail,
                ];
            }
        }

        return ['ok' => empty($shortages), 'shortages' => $shortages];
    }

    public function deductForOrder(string $orderCode, string $customerName, array $cartItems): array
    {
        $demands = $this->buildCartDemand($cartItems);
        $deducted = [];

        foreach ($demands as $d) {
            $stockItem = $this->inventory->findByLink($d['linked_type'], $d['group_code'], $d['item_code']);
            if (!$stockItem) {
                continue;
            }
            $label = $d['linked_type'] === 'CUSTOM_ITEM' ? 'Pesanan Custom' : 'Pesanan Produk';
            $updated = $this->inventory->adjustStock(
                (int)$stockItem['id'],
                -$d['qty'],
                "{$label} - {$customerName}",
                $orderCode
            );
            if ($updated !== null) {
                $deducted[] = $updated;
            }
        }

        return $deducted;
    }

    public function restoreForOrder(string $orderCode, string $customerName): array
    {
        $movements = $this->inventory->getNegativeMovementsByRef($orderCode);
        $restored = [];

        foreach ($movements as $mv) {
            $qty = max(0, (int)($mv['qty'] ?? 0));
            if ($qty <= 0) {
                continue;
            }
            $updated = $this->inventory->adjustStock(
                (int)$mv['inventory_item_id'],
                $qty,
                "Pembatalan Pesanan - {$customerName}",
                $orderCode
            );
            if ($updated !== null) {
                $restored[] = $updated;
            }
        }

        return $restored;
    }
}
