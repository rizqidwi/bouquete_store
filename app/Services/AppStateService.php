<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppUrl;
use App\Core\Auth;
use App\Core\Database;
use PDO;

final class AppStateService
{
    public static function getStorefrontState(): array
    {
        $pdo = Database::pdo();
        $setup = self::fetchStoreSetup($pdo);
        $products = self::fetchProducts($pdo, true);
        $master = self::fetchMaster($pdo);
        $inventory = self::fetchInventory($pdo, false);
        $vouchers = self::fetchVouchers($pdo, true);

        Auth::startSession();
        $cart = $_SESSION['cart'] ?? [];
        if (!is_array($cart)) {
            $cart = [];
        }

        return [
            'storeSetup'      => $setup,
            'catalogProducts' => $products,
            'master'          => $master,
            'inventory'       => $inventory,
            'cart'            => $cart,
            'crm'             => [
                'vouchers' => $vouchers,
            ],
        ];
    }

    public static function getAdminState(): array
    {
        $pdo = Database::pdo();
        $setup = self::fetchStoreSetup($pdo);
        $products = self::fetchProducts($pdo, false);
        $master = self::fetchMaster($pdo);
        $inventory = self::fetchInventory($pdo, true);
        $orders = self::fetchOrders($pdo);
        $accounting = self::fetchAccounting($pdo, $setup);
        $crm = self::fetchCrm($pdo, $setup);

        Auth::startSession();
        $cart = $_SESSION['cart'] ?? [];

        return [
            'storeSetup'      => $setup,
            'catalogProducts' => $products,
            'master'          => $master,
            'inventory'       => $inventory,
            'cart'            => is_array($cart) ? $cart : [],
            'orders'          => $orders,
            'accounting'      => $accounting,
            'crm'             => $crm,
        ];
    }

    private static function formatDateTimeLocal(?string $val): string
    {
        if (empty($val)) {
            return '';
        }
        return str_replace(' ', 'T', substr($val, 0, 16));
    }

    private static function fetchStoreSetup(PDO $pdo): array
    {
        $s = $pdo->query('SELECT * FROM store_settings WHERE id = 1')->fetch() ?: [];
        $tiers = $pdo->query('SELECT * FROM dp_tiers ORDER BY sort_order ASC, min_total ASC')->fetchAll();

        return [
            'storeName'          => $s['store_name'] ?? 'Bloom & Craft Atelier',
            'tagline'            => $s['tagline'] ?? '',
            'address'            => $s['address'] ?? '',
            'whatsappNumber'     => $s['whatsapp_number'] ?? '6281234567890',
            'openHours'          => $s['open_hours'] ?? '08:00 - 20:00 WIB',
            'storeLogoDataUrl'   => $s['store_logo_path'] ?? null,
            'receiptLogoDataUrl' => $s['receipt_logo_path'] ?? null,
            'showLogoOnReceipt'  => !isset($s['show_logo_on_receipt']) || (int)$s['show_logo_on_receipt'] === 1,
            'themePrimaryHex'    => $s['theme_primary_hex'] ?? '#B05063',
            'themeBgHex'         => $s['theme_bg_hex'] ?? '#FAF7F2',
            'themeCardHex'       => $s['theme_card_hex'] ?? '#FFFDFB',
            'themeAutoCard'      => !isset($s['theme_auto_card']) || (int)$s['theme_auto_card'] === 1,
            'requireDp'          => !isset($s['require_dp']) || (int)$s['require_dp'] === 1,
            'dpType'             => $s['dp_type'] ?? 'TIERED',
            'dpValue'            => (float)($s['dp_value'] ?? 50),
            'dpTiers'            => array_map(static fn($t) => [
                'id'       => 'TIER-' . $t['id'],
                'minTotal' => (float)$t['min_total'],
                'maxTotal' => (float)$t['max_total'],
                'mode'     => $t['mode'],
                'value'    => (float)$t['dp_value'],
            ], $tiers),
            'minOrderForDp'      => (float)($s['min_order_for_dp'] ?? 99999),
            'allowFullPayment'   => !isset($s['allow_full_payment']) || (int)$s['allow_full_payment'] === 1,
            'useUniqueCode'      => !empty($s['use_unique_code']),
            'qrisMerchantName'   => $s['qris_merchant_name'] ?? 'BLOOM & CRAFT ATELIER',
            'qrisCustomImage'    => $s['qris_image_path'] ?? null,
            'paperWidth'         => (int)($s['paper_width_mm'] ?? 58),
            'receiptFooter'      => $s['receipt_footer'] ?? '',
            '_raw'               => $s,
        ];
    }

    private static function resolvePublicPath(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }
        $p = trim($path);
        if (str_starts_with($p, 'data:') || str_starts_with($p, 'http://') || str_starts_with($p, 'https://') || str_starts_with($p, '/')) {
            return $p;
        }
        return AppUrl::baseUrl() . '/' . ltrim($p, '/');
    }

    private static function fetchProducts(PDO $pdo, bool $onlyActive): array
    {
        $sql = $onlyActive ? 'SELECT * FROM products WHERE is_active = 1 ORDER BY id ASC' : 'SELECT * FROM products ORDER BY id ASC';
        $rows = $pdo->query($sql)->fetchAll();
        return array_map(static function ($p): array {
            $rawImages = [];
            if (!empty($p['images_json'])) {
                $decodedImgs = json_decode((string)$p['images_json'], true);
                if (is_array($decodedImgs)) {
                    $rawImages = $decodedImgs;
                }
            }
            if (empty($rawImages) && !empty($p['image_path'])) {
                $rawImages = [(string)$p['image_path']];
            }

            $resolvedImages = [];
            foreach ($rawImages as $imgItem) {
                $resolved = self::resolvePublicPath(is_string($imgItem) ? $imgItem : null);
                if ($resolved !== null) {
                    $resolvedImages[] = $resolved;
                }
            }

            $sizes = [];
            if (!empty($p['sizes_json'])) {
                $decodedSizes = json_decode((string)$p['sizes_json'], true);
                if (is_array($decodedSizes)) {
                    foreach ($decodedSizes as $idx => $sz) {
                        if (!is_array($sz)) {
                            continue;
                        }
                        $szName = trim((string)($sz['name'] ?? ''));
                        $szPrice = (float)($sz['price'] ?? 0);
                        if ($szName === '' || $szPrice <= 0) {
                            continue;
                        }
                        $sizes[] = [
                            'id'    => (string)($sz['id'] ?? ('PSZ-' . ($idx + 1))),
                            'name'  => $szName,
                            'desc'  => trim((string)($sz['desc'] ?? '')),
                            'price' => $szPrice,
                        ];
                    }
                }
            }

            $basePrice = (float)$p['price'];
            if (!empty($sizes)) {
                $basePrice = min(array_map(static fn($s) => (float)$s['price'], $sizes));
            }

            return [
                'id'           => $p['code'],
                'name'         => $p['name'],
                'category'     => $p['category'],
                'price'        => $basePrice,
                'badge'        => $p['badge'] ?? '',
                'desc'         => $p['description'] ?? '',
                'imageDataUrl' => $resolvedImages[0] ?? null,
                'images'       => $resolvedImages,
                'sizes'        => $sizes,
                'isActive'     => (int)$p['is_active'] === 1,
            ];
        }, $rows);
    }

    private static function fetchMaster(PDO $pdo): array
    {
        $cats = $pdo->query('SELECT name FROM product_categories ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_COLUMN);
        $productSizesRows = $pdo->query('SELECT name, description FROM product_sizes ORDER BY sort_order ASC, id ASC')->fetchAll();
        $productSizes = array_map(static fn($r) => [
            'name' => (string)$r['name'],
            'desc' => (string)($r['description'] ?? ''),
        ], $productSizesRows);
        $budgets = $pdo->query('SELECT amount FROM budget_presets ORDER BY amount ASC')->fetchAll(PDO::FETCH_COLUMN);
        $groups = $pdo->query('SELECT * FROM custom_groups ORDER BY sort_order ASC, id ASC')->fetchAll();

        $sizePricesRows = $pdo->query('SELECT custom_item_id, size_item_code, price FROM custom_item_size_prices')->fetchAll();
        $sizePricesMap = [];
        foreach ($sizePricesRows as $sp) {
            $sizePricesMap[(int)$sp['custom_item_id']][$sp['size_item_code']] = (float)$sp['price'];
        }

        $itemsRows = $pdo->query('SELECT * FROM custom_items ORDER BY sort_order ASC, id ASC')->fetchAll();
        $itemsByGroup = [];
        foreach ($itemsRows as $it) {
            $itemArr = [
                'id'          => $it['code'],
                'name'        => $it['name'],
                'desc'        => $it['description'] ?? '',
                'pricingMode' => $it['pricing_mode'] ?? 'FLAT',
                'price'       => (float)$it['base_price'],
                'inStock'     => (int)$it['in_stock'] === 1,
            ];
            if (!empty($it['parent_item_code'])) {
                $itemArr['parentItemId'] = $it['parent_item_code'];
            }
            if (!empty($it['max_slots'])) {
                $itemArr['maxSlots'] = (int)$it['max_slots'];
            }
            if (!empty($it['slot_weight']) && (int)$it['slot_weight'] > 1) {
                $itemArr['slots'] = (int)$it['slot_weight'];
            } elseif ($it['pricing_mode'] === 'FLAT') {
                $itemArr['slots'] = (int)($it['slot_weight'] ?? 1);
            }
            if (!empty($it['hex_code'])) {
                $itemArr['hex'] = $it['hex_code'];
            }
            if ($it['pricing_mode'] === 'BY_SIZE' && !empty($sizePricesMap[(int)$it['id']])) {
                $itemArr['priceBySize'] = $sizePricesMap[(int)$it['id']];
            }
            $itemsByGroup[(int)$it['group_id']][] = $itemArr;
        }

        $mappedGroups = array_map(static function ($g) use ($itemsByGroup) {
            $arr = [
                'id'            => $g['code'],
                'name'          => $g['name'],
                'subtitle'      => $g['subtitle'] ?? '',
                'selectionMode' => $g['selection_mode'],
                'required'      => (int)$g['is_required'] === 1,
                'isActive'      => (int)$g['is_active'] === 1,
                'items'         => $itemsByGroup[(int)$g['id']] ?? [],
            ];
            if (!empty($g['filter_by_group_code'])) {
                $arr['filterByGroupId'] = $g['filter_by_group_code'];
            }
            if (!empty($g['max_select'])) {
                $arr['maxSelect'] = (int)$g['max_select'];
            }
            return $arr;
        }, $groups);

        return [
            'productCategories' => array_values($cats),
            'productSizes'      => array_values($productSizes),
            'budgetPresets'     => array_map('floatval', $budgets),
            'customGroups'      => $mappedGroups,
        ];
    }

    private static function fetchInventory(PDO $pdo, bool $includeMovements): array
    {
        $rows = $pdo->query('SELECT * FROM inventory_items ORDER BY id DESC')->fetchAll();
        $items = array_map(static fn($r) => [
            'id'            => 'STK-' . $r['id'],
            'dbId'          => (int)$r['id'],
            'sku'           => $r['sku'],
            'name'          => $r['name'],
            'itemType'      => $r['item_type'],
            'unit'          => $r['unit'],
            'stock'         => (int)$r['stock'],
            'minStock'      => (int)$r['min_stock'],
            'unitCost'      => (float)$r['unit_cost'],
            'linkedType'    => $r['linked_type'],
            'linkedGroupId' => $r['linked_group_code'] ?? '',
            'linkedId'      => $r['linked_item_code'] ?? '',
        ], $rows);

        $movements = [];
        if ($includeMovements) {
            $movRows = $pdo->query(
                'SELECT m.*, i.name AS item_name
                 FROM inventory_movements m
                 JOIN inventory_items i ON i.id = m.inventory_item_id
                 ORDER BY m.id DESC LIMIT 200'
            )->fetchAll();
            $movements = array_map(static fn($m) => [
                'id'           => 'MOV-' . $m['id'],
                'createdAt'    => date('d/m/Y H:i', strtotime((string)$m['created_at']) ?: time()),
                'itemId'       => 'STK-' . $m['inventory_item_id'],
                'itemName'     => $m['item_name'],
                'delta'        => (int)$m['delta'],
                'balanceAfter' => (int)$m['balance_after'],
                'reason'       => $m['reason'],
                'refCode'      => $m['ref_code'] ?? '-',
            ], $movRows);
        }

        return ['items' => $items, 'movements' => $movements];
    }

    private static function fetchOrders(PDO $pdo): array
    {
        $orders = $pdo->query('SELECT * FROM orders ORDER BY id DESC')->fetchAll();
        $itemsRows = $pdo->query('SELECT * FROM order_items ORDER BY id ASC')->fetchAll();
        $byOrder = [];
        foreach ($itemsRows as $it) {
            $byOrder[(int)$it['order_id']][] = [
                'mode'        => $it['item_mode'],
                'name'        => $it['item_name'],
                'qty'         => (int)$it['qty'],
                'subtotal'    => (float)$it['subtotal'],
                'detailsText' => $it['details_text'] ?? '',
            ];
        }

        return array_map(static function ($o) use ($byOrder) {
            $rawProof = (string)($o['proof_file_path'] ?? '');
            $isImagePath = str_starts_with($rawProof, 'uploads/') || str_starts_with($rawProof, 'data:') || str_starts_with($rawProof, '/');
            return [
                'orderCode'       => $o['order_code'],
                'createdAt'       => date('d/m/Y H:i', strtotime((string)$o['created_at']) ?: time()),
                'customerName'    => $o['customer_name'],
                'customerWa'      => $o['customer_wa'],
                'fulfillment'     => $o['fulfillment_type'],
                'address'         => $o['delivery_address'] ?: '-',
                'schedule'        => substr((string)$o['schedule_at'], 0, 16),
                'items'           => $byOrder[(int)$o['id']] ?? [],
                'totalAmount'     => (float)$o['total_amount'],
                'dpPaid'          => (float)$o['dp_paid'],
                'remainingAmount' => (float)$o['remaining_amount'],
                'dpStatus'        => $o['dp_status'],
                'proofLabel'      => $rawProof !== '' ? $rawProof : '-',
                'proofUrl'        => $isImagePath ? self::resolvePublicPath($rawProof) : null,
                'stockDeducted'   => (int)$o['stock_deducted'] === 1,
            ];
        }, $orders);
    }

    private static function fetchAccounting(PDO $pdo, array $setup): array
    {
        $raw = $setup['_raw'] ?? [];
        $txRows = $pdo->query('SELECT * FROM cash_transactions ORDER BY tx_date DESC, id DESC')->fetchAll();
        return [
            'openingCashBalance' => (float)($raw['opening_cash_balance'] ?? 0),
            'openingBalanceDate' => (string)($raw['opening_balance_date'] ?? date('Y-m-d')),
            'cashTransactions'   => array_map(static fn($t) => [
                'id'          => 'KAS-' . $t['id'],
                'date'        => $t['tx_date'],
                'type'        => $t['tx_type'],
                'pnlGroup'    => $t['pnl_group'],
                'category'    => $t['category'],
                'account'     => $t['account_name'],
                'amount'      => (float)$t['amount'],
                'description' => $t['description'] ?? '',
            ], $txRows),
        ];
    }

    private static function fetchVouchers(PDO $pdo, bool $onlyActive): array
    {
        $sql = $onlyActive ? 'SELECT * FROM vouchers WHERE is_active = 1 ORDER BY id DESC' : 'SELECT * FROM vouchers ORDER BY id DESC';
        $rows = $pdo->query($sql)->fetchAll();
        return array_map(static fn($v) => [
            'id'            => 'VCH-' . $v['id'],
            'code'          => $v['code'],
            'title'         => $v['title'],
            'type'          => $v['discount_type'],
            'value'         => (float)$v['discount_value'],
            'minOrder'      => (float)$v['min_order_amount'],
            'minQty'        => max(1, (int)($v['min_item_qty'] ?? 1)),
            'startAt'       => self::formatDateTimeLocal($v['start_at'] ?? null),
            'endAt'         => self::formatDateTimeLocal($v['end_at'] ?? null),
            'targetSegment' => $v['target_segment'] ?? 'ALL',
            'isActive'      => (int)$v['is_active'] === 1,
        ], $rows);
    }

    private static function fetchCrm(PDO $pdo, array $setup): array
    {
        $raw = $setup['_raw'] ?? [];
        $custRows = $pdo->query('SELECT * FROM customers ORDER BY id DESC')->fetchAll();
        $occRows = $pdo->query('SELECT * FROM customer_occasions ORDER BY occasion_date ASC')->fetchAll();
        $occByCust = [];
        foreach ($occRows as $oc) {
            $occByCust[(int)$oc['customer_id']][] = [
                'id'    => 'OCC-' . $oc['id'],
                'label' => $oc['label'],
                'date'  => $oc['occasion_date'],
            ];
        }

        return [
            'pointsPerAmount' => (float)($raw['loyalty_points_per_amount'] ?? 10000),
            'pointsStartAt'   => self::formatDateTimeLocal($raw['loyalty_start_at'] ?? null),
            'pointsEndAt'     => self::formatDateTimeLocal($raw['loyalty_end_at'] ?? null),
            'customers'       => array_map(static fn($c) => [
                'id'              => 'CUST-' . $c['id'],
                'name'            => $c['name'],
                'wa'              => $c['whatsapp_number'],
                'notes'           => $c['preference_notes'] ?? '',
                'points'          => (int)$c['loyalty_points'],
                'lastContactedAt' => $c['last_contacted_at'] ?? '',
                'occasions'       => $occByCust[(int)$c['id']] ?? [],
            ], $custRows),
            'vouchers'        => self::fetchVouchers($pdo, false),
            'waTemplates'     => [
                'occasionReminder'   => $raw['wa_tpl_occasion'] ?? '',
                'afterSales'         => $raw['wa_tpl_after_sales'] ?? '',
                'settlementReminder' => $raw['wa_tpl_settlement'] ?? '',
            ],
        ];
    }
}
