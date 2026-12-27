<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\AppUrl;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\AppStateService;
use App\Services\SchemaMigrator;
use PDO;
use Throwable;

final class StateSyncApiController extends Controller
{
    public function sync(Request $request): void
    {
        $state = $request->input('state', []);
        if (!is_array($state)) {
            $this->json(['ok' => false, 'message' => 'State payload tidak valid.'], 422);
            return;
        }

        $pdo = Database::pdo();
        SchemaMigrator::ensureUpToDate($pdo);
        $pdo->beginTransaction();
        try {
            if (!empty($state['storeSetup']) && is_array($state['storeSetup'])) {
                self::syncStoreSetup($pdo, $state['storeSetup'], $state['accounting'] ?? null, $state['crm'] ?? null);
            }
            if (array_key_exists('catalogProducts', $state) && is_array($state['catalogProducts'])) {
                self::syncProducts($pdo, $state['catalogProducts']);
            }
            if (array_key_exists('master', $state) && is_array($state['master'])) {
                self::syncMaster($pdo, $state['master']);
            }
            if (array_key_exists('inventory', $state) && is_array($state['inventory'])) {
                self::syncInventory($pdo, $state['inventory']);
            }
            if (array_key_exists('orders', $state) && is_array($state['orders'])) {
                self::syncOrders($pdo, $state['orders']);
            }
            if (array_key_exists('accounting', $state) && is_array($state['accounting'])) {
                self::syncAccounting($pdo, $state['accounting']);
            }
            if (array_key_exists('crm', $state) && is_array($state['crm'])) {
                self::syncCrm($pdo, $state['crm']);
            }

            $pdo->commit();
            $this->json(['ok' => true, 'state' => AppStateService::getAdminState()]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->json(['ok' => false, 'message' => 'Gagal menyimpan ke database: ' . $e->getMessage()], 500);
        }
    }

    private static function toMysqlDatetime(?string $val): ?string
    {
        if ($val === null || trim($val) === '') {
            return null;
        }
        $clean = str_replace('T', ' ', trim($val));
        return strlen($clean) === 16 ? $clean . ':00' : $clean;
    }

    private static function toMysqlDate(?string $val): ?string
    {
        $v = trim((string)$val);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }

    private static function syncStoreSetup(PDO $pdo, array $s, ?array $acc, ?array $crm): void
    {
        $pHex = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($s['themePrimaryHex'] ?? '')) ? strtoupper((string)$s['themePrimaryHex']) : '#B05063';
        $bgHex = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($s['themeBgHex'] ?? '')) ? strtoupper((string)$s['themeBgHex']) : '#FAF7F2';
        $cardHex = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)($s['themeCardHex'] ?? '')) ? strtoupper((string)$s['themeCardHex']) : '#FFFDFB';
        $paperRaw = (int)($s['paperWidth'] ?? 58);
        $paperWidth = in_array($paperRaw, [58, 80], true) ? $paperRaw : 58;
        $dpTypeRaw = (string)($s['dpType'] ?? 'TIERED');
        $dpType = in_array($dpTypeRaw, ['TIERED', 'PERCENT', 'FIXED'], true) ? $dpTypeRaw : 'TIERED';

        $stmt = $pdo->prepare(
            'UPDATE store_settings SET
                store_name = :store_name, tagline = :tagline, address = :address,
                whatsapp_number = :wa, open_hours = :hours,
                store_logo_path = :store_logo, receipt_logo_path = :receipt_logo,
                show_logo_on_receipt = :show_receipt_logo,
                theme_primary_hex = :p, theme_bg_hex = :bg, theme_card_hex = :card, theme_auto_card = :auto_card,
                require_dp = :req_dp, dp_type = :dp_type, dp_value = :dp_val, min_order_for_dp = :min_dp,
                allow_full_payment = :allow_full, use_unique_code = :uniq,
                qris_merchant_name = :qris_name, qris_image_path = :qris_img,
                paper_width_mm = :paper, receipt_footer = :footer,
                loyalty_points_per_amount = :pts_per, loyalty_start_at = :pts_start, loyalty_end_at = :pts_end,
                opening_cash_balance = :open_bal, opening_balance_date = :open_date,
                wa_tpl_occasion = :tpl_occ, wa_tpl_after_sales = :tpl_as, wa_tpl_settlement = :tpl_settle
             WHERE id = 1'
        );
        $stmt->execute([
            'store_name'        => mb_substr((string)($s['storeName'] ?? 'Bloom & Craft Atelier'), 0, 150),
            'tagline'           => mb_substr((string)($s['tagline'] ?? ''), 0, 255),
            'address'           => mb_substr((string)($s['address'] ?? ''), 0, 255),
            'wa'                => mb_substr((string)($s['whatsappNumber'] ?? ''), 0, 30),
            'hours'             => mb_substr((string)($s['openHours'] ?? ''), 0, 100),
            'store_logo'        => $s['storeLogoDataUrl'] ?? null,
            'receipt_logo'      => $s['receiptLogoDataUrl'] ?? null,
            'show_receipt_logo' => !isset($s['showLogoOnReceipt']) || $s['showLogoOnReceipt'] ? 1 : 0,
            'p'                 => $pHex,
            'bg'                => $bgHex,
            'card'              => $cardHex,
            'auto_card'         => !isset($s['themeAutoCard']) || $s['themeAutoCard'] ? 1 : 0,
            'req_dp'            => !empty($s['requireDp']) ? 1 : 0,
            'dp_type'           => $dpType,
            'dp_val'            => (float)($s['dpValue'] ?? 50),
            'min_dp'            => (float)($s['minOrderForDp'] ?? 99999),
            'allow_full'        => !isset($s['allowFullPayment']) || $s['allowFullPayment'] ? 1 : 0,
            'uniq'              => !empty($s['useUniqueCode']) ? 1 : 0,
            'qris_name'         => mb_substr((string)($s['qrisMerchantName'] ?? ''), 0, 150),
            'qris_img'          => $s['qrisCustomImage'] ?? null,
            'paper'             => $paperWidth,
            'footer'            => (string)($s['receiptFooter'] ?? ''),
            'pts_per'           => (float)($crm['pointsPerAmount'] ?? 10000),
            'pts_start'         => self::toMysqlDatetime($crm['pointsStartAt'] ?? null),
            'pts_end'           => self::toMysqlDatetime($crm['pointsEndAt'] ?? null),
            'open_bal'          => (float)($acc['openingCashBalance'] ?? 0),
            'open_date'         => self::toMysqlDate($acc['openingBalanceDate'] ?? date('Y-m-d')) ?? date('Y-m-d'),
            'tpl_occ'           => (string)($crm['waTemplates']['occasionReminder'] ?? ''),
            'tpl_as'            => (string)($crm['waTemplates']['afterSales'] ?? ''),
            'tpl_settle'        => (string)($crm['waTemplates']['settlementReminder'] ?? ''),
        ]);

        if (isset($s['dpTiers']) && is_array($s['dpTiers'])) {
            $pdo->exec('DELETE FROM dp_tiers');
            $ins = $pdo->prepare('INSERT INTO dp_tiers (min_total, max_total, mode, dp_value, sort_order) VALUES (:min, :max, :mode, :val, :sort)');
            foreach ($s['dpTiers'] as $i => $t) {
                $ins->execute([
                    'min'  => (float)($t['minTotal'] ?? 0),
                    'max'  => (float)($t['maxTotal'] ?? 0),
                    'mode' => in_array($t['mode'] ?? 'PERCENT', ['PERCENT', 'FIXED'], true) ? $t['mode'] : 'PERCENT',
                    'val'  => (float)($t['value'] ?? 50),
                    'sort' => $i + 1,
                ]);
            }
        }
    }

    private static function syncProducts(PDO $pdo, array $products): void
    {
        $pdo->exec('DELETE FROM products');
        $ins = $pdo->prepare(
            'INSERT INTO products (code, name, category, price, badge, image_path, images_json, sizes_json, description, is_active)
             VALUES (:code, :name, :cat, :price, :badge, :img, :imgs_json, :sizes_json, :desc, :active)'
        );
        $seenCodes = [];
        $basePrefix = AppUrl::baseUrl() . '/';
        $normalizeImg = static function ($raw) use ($basePrefix): ?string {
            if (!is_string($raw) || trim($raw) === '') {
                return null;
            }
            $s = trim($raw);
            if ($basePrefix !== '/' && str_starts_with($s, $basePrefix)) {
                return substr($s, strlen($basePrefix));
            }
            return $s;
        };

        foreach ($products as $p) {
            $code = mb_substr(trim((string)($p['id'] ?? 'PRD-' . uniqid())), 0, 40);
            if ($code === '' || isset($seenCodes[$code])) {
                continue;
            }
            $seenCodes[$code] = true;

            $cleanImages = [];
            if (!empty($p['images']) && is_array($p['images'])) {
                foreach ($p['images'] as $im) {
                    $norm = $normalizeImg($im);
                    if ($norm !== null) {
                        $cleanImages[] = $norm;
                    }
                }
            }
            if (empty($cleanImages)) {
                $single = $normalizeImg($p['imageDataUrl'] ?? null);
                if ($single !== null) {
                    $cleanImages[] = $single;
                }
            }

            $cleanSizes = [];
            if (!empty($p['sizes']) && is_array($p['sizes'])) {
                foreach ($p['sizes'] as $idx => $sz) {
                    if (!is_array($sz)) {
                        continue;
                    }
                    $szName = mb_substr(trim((string)($sz['name'] ?? '')), 0, 100);
                    $szPrice = (float)($sz['price'] ?? 0);
                    if ($szName === '' || $szPrice <= 0) {
                        continue;
                    }
                    $cleanSizes[] = [
                        'id'    => mb_substr((string)($sz['id'] ?? ('PSZ-' . ($idx + 1))), 0, 40),
                        'name'  => $szName,
                        'desc'  => mb_substr(trim((string)($sz['desc'] ?? '')), 0, 150),
                        'price' => $szPrice,
                    ];
                }
            }

            $price = (float)($p['price'] ?? 0);
            if (!empty($cleanSizes)) {
                $price = min(array_map(static fn($s) => (float)$s['price'], $cleanSizes));
            }

            $ins->execute([
                'code'       => $code,
                'name'       => mb_substr((string)($p['name'] ?? ''), 0, 150),
                'cat'        => mb_substr((string)($p['category'] ?? 'Fresh Flower'), 0, 100),
                'price'      => $price,
                'badge'      => mb_substr((string)($p['badge'] ?? ''), 0, 60),
                'img'        => $cleanImages[0] ?? null,
                'imgs_json'  => !empty($cleanImages) ? json_encode($cleanImages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'sizes_json' => !empty($cleanSizes) ? json_encode($cleanSizes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'desc'       => (string)($p['desc'] ?? ''),
                'active'     => !isset($p['isActive']) || $p['isActive'] ? 1 : 0,
            ]);
        }
    }

    private static function syncMaster(PDO $pdo, array $master): void
    {
        if (isset($master['productCategories']) && is_array($master['productCategories'])) {
            $pdo->exec('DELETE FROM product_categories');
            $insCat = $pdo->prepare('INSERT INTO product_categories (name, sort_order) VALUES (:name, :sort)');
            foreach ($master['productCategories'] as $i => $cat) {
                $insCat->execute(['name' => mb_substr((string)$cat, 0, 100), 'sort' => $i + 1]);
            }
        }

        if (isset($master['productSizes']) && is_array($master['productSizes'])) {
            $pdo->exec('DELETE FROM product_sizes');
            $insSz = $pdo->prepare('INSERT INTO product_sizes (name, description, sort_order) VALUES (:name, :desc, :sort)');
            $seenSizes = [];
            foreach ($master['productSizes'] as $i => $sz) {
                $szName = is_array($sz) ? trim((string)($sz['name'] ?? '')) : trim((string)$sz);
                $szDesc = is_array($sz) ? trim((string)($sz['desc'] ?? '')) : '';
                if ($szName === '' || isset($seenSizes[strtolower($szName)])) {
                    continue;
                }
                $seenSizes[strtolower($szName)] = true;
                $insSz->execute([
                    'name' => mb_substr($szName, 0, 100),
                    'desc' => mb_substr($szDesc, 0, 255),
                    'sort' => $i + 1,
                ]);
            }
        }

        if (isset($master['budgetPresets']) && is_array($master['budgetPresets'])) {
            $pdo->exec('DELETE FROM budget_presets');
            $insB = $pdo->prepare('INSERT INTO budget_presets (amount) VALUES (:amt)');
            foreach (array_unique(array_map('floatval', $master['budgetPresets'])) as $amt) {
                if ($amt > 0) {
                    $insB->execute(['amt' => $amt]);
                }
            }
        }

        if (isset($master['customGroups']) && is_array($master['customGroups'])) {
            $pdo->exec('DELETE FROM custom_item_size_prices');
            $pdo->exec('DELETE FROM custom_items');
            $pdo->exec('DELETE FROM custom_groups');

            $insG = $pdo->prepare(
                'INSERT INTO custom_groups (code, name, subtitle, selection_mode, filter_by_group_code, max_select, is_required, is_active, sort_order)
                 VALUES (:code, :name, :sub, :mode, :filter, :max_sel, :req, :act, :sort)'
            );
            $insI = $pdo->prepare(
                'INSERT INTO custom_items (code, group_id, parent_item_code, name, description, pricing_mode, base_price, max_slots, slot_weight, hex_code, in_stock, sort_order)
                 VALUES (:code, :gid, :parent, :name, :desc, :pmode, :price, :max_slots, :slots, :hex, :stock, :sort)'
            );
            $insSp = $pdo->prepare('INSERT INTO custom_item_size_prices (custom_item_id, size_item_code, price) VALUES (:cid, :scode, :price)');

            foreach ($master['customGroups'] as $gi => $g) {
                $insG->execute([
                    'code'    => (string)$g['id'],
                    'name'    => (string)$g['name'],
                    'sub'     => (string)($g['subtitle'] ?? ''),
                    'mode'    => (string)($g['selectionMode'] ?? 'SINGLE'),
                    'filter'  => $g['filterByGroupId'] ?? null,
                    'max_sel' => isset($g['maxSelect']) ? (int)$g['maxSelect'] : null,
                    'req'     => !empty($g['required']) ? 1 : 0,
                    'act'     => !isset($g['isActive']) || $g['isActive'] ? 1 : 0,
                    'sort'    => $gi + 1,
                ]);
                $gid = (int)$pdo->lastInsertId();

                foreach (($g['items'] ?? []) as $ii => $it) {
                    $insI->execute([
                        'code'      => (string)$it['id'],
                        'gid'       => $gid,
                        'parent'    => $it['parentItemId'] ?? null,
                        'name'      => (string)$it['name'],
                        'desc'      => (string)($it['desc'] ?? ''),
                        'pmode'     => ($it['pricingMode'] ?? 'FLAT') === 'BY_SIZE' ? 'BY_SIZE' : 'FLAT',
                        'price'     => (float)($it['price'] ?? 0),
                        'max_slots' => isset($it['maxSlots']) ? (int)$it['maxSlots'] : null,
                        'slots'     => max(1, (int)($it['slots'] ?? 1)),
                        'hex'       => $it['hex'] ?? null,
                        'stock'     => !isset($it['inStock']) || $it['inStock'] ? 1 : 0,
                        'sort'      => $ii + 1,
                    ]);
                    $cid = (int)$pdo->lastInsertId();
                    if (($it['pricingMode'] ?? 'FLAT') === 'BY_SIZE' && !empty($it['priceBySize']) && is_array($it['priceBySize'])) {
                        foreach ($it['priceBySize'] as $szCode => $szPrice) {
                            $insSp->execute(['cid' => $cid, 'scode' => (string)$szCode, 'price' => (float)$szPrice]);
                        }
                    }
                }
            }
        }
    }

    private static function syncInventory(PDO $pdo, array $inv): void
    {
        if (!isset($inv['items']) || !is_array($inv['items'])) {
            return;
        }
        $pdo->exec('DELETE FROM inventory_movements');
        $pdo->exec('DELETE FROM inventory_items');

        $insI = $pdo->prepare(
            'INSERT INTO inventory_items (sku, name, item_type, unit, stock, min_stock, unit_cost, linked_type, linked_group_code, linked_item_code)
             VALUES (:sku, :name, :type, :unit, :stock, :min, :cost, :ltype, :lgid, :lid)'
        );
        $idMap = [];
        $seenSku = [];
        foreach (array_reverse($inv['items']) as $it) {
            $sku = strtoupper(trim((string)($it['sku'] ?? '')));
            if ($sku === '' || isset($seenSku[$sku])) {
                continue;
            }
            $seenSku[$sku] = true;
            $ltypeRaw = (string)($it['linkedType'] ?? 'NONE');
            $insI->execute([
                'sku'   => $sku,
                'name'  => (string)$it['name'],
                'type'  => ($it['itemType'] ?? 'BAHAN') === 'BARANG' ? 'BARANG' : 'BAHAN',
                'unit'  => (string)($it['unit'] ?? 'pcs'),
                'stock' => max(0, (int)($it['stock'] ?? 0)),
                'min'   => max(0, (int)($it['minStock'] ?? 0)),
                'cost'  => max(0, (float)($it['unitCost'] ?? 0)),
                'ltype' => in_array($ltypeRaw, ['NONE', 'CUSTOM_ITEM', 'CATALOG_PRODUCT'], true) ? $ltypeRaw : 'NONE',
                'lgid'  => !empty($it['linkedGroupId']) ? (string)$it['linkedGroupId'] : null,
                'lid'   => !empty($it['linkedId']) ? (string)$it['linkedId'] : null,
            ]);
            $idMap[(string)$it['id']] = (int)$pdo->lastInsertId();
        }

        $insM = $pdo->prepare(
            'INSERT INTO inventory_movements (inventory_item_id, delta, balance_after, reason, ref_code)
             VALUES (:iid, :delta, :bal, :reason, :ref)'
        );
        foreach (array_reverse($inv['movements'] ?? []) as $m) {
            $dbItemId = $idMap[(string)($m['itemId'] ?? '')] ?? null;
            if ($dbItemId === null) {
                continue;
            }
            $insM->execute([
                'iid'    => $dbItemId,
                'delta'  => (int)($m['delta'] ?? 0),
                'bal'    => (int)($m['balanceAfter'] ?? 0),
                'reason' => (string)($m['reason'] ?? ''),
                'ref'    => (string)($m['refCode'] ?? 'MANUAL'),
            ]);
        }
    }

    private static function syncOrders(PDO $pdo, array $orders): void
    {
        $upd = $pdo->prepare('UPDATE orders SET dp_status = :status, dp_paid = :dp_paid, remaining_amount = :rem WHERE order_code = :code');
        foreach ($orders as $o) {
            $upd->execute([
                'status'  => (string)($o['dpStatus'] ?? 'Menunggu Verifikasi DP'),
                'dp_paid' => (float)($o['dpPaid'] ?? 0),
                'rem'     => (float)($o['remainingAmount'] ?? 0),
                'code'    => (string)($o['orderCode'] ?? ''),
            ]);
        }
    }

    private static function syncAccounting(PDO $pdo, array $acc): void
    {
        if (!isset($acc['cashTransactions']) || !is_array($acc['cashTransactions'])) {
            return;
        }
        $pdo->exec('DELETE FROM cash_transactions');
        $ins = $pdo->prepare(
            'INSERT INTO cash_transactions (tx_date, tx_type, pnl_group, category, account_name, amount, description)
             VALUES (:dt, :tp, :pnl, :cat, :acc, :amt, :desc)'
        );
        foreach (array_reverse($acc['cashTransactions']) as $tx) {
            $pnlRaw = (string)($tx['pnlGroup'] ?? 'OPEX');
            $ins->execute([
                'dt'   => self::toMysqlDate($tx['date'] ?? null) ?? date('Y-m-d'),
                'tp'   => ($tx['type'] ?? 'OUT') === 'IN' ? 'IN' : 'OUT',
                'pnl'  => in_array($pnlRaw, ['HPP', 'OPEX', 'OTHER_INCOME', 'CAPITAL', 'SALES'], true) ? $pnlRaw : 'OPEX',
                'cat'  => (string)($tx['category'] ?? ''),
                'acc'  => (string)($tx['account'] ?? 'Kas Toko'),
                'amt'  => (float)($tx['amount'] ?? 0),
                'desc' => (string)($tx['description'] ?? ''),
            ]);
        }
    }

    private static function syncCrm(PDO $pdo, array $crm): void
    {
        if (isset($crm['customers']) && is_array($crm['customers'])) {
            $pdo->exec('DELETE FROM customer_occasions');
            $pdo->exec('DELETE FROM customers');
            $insC = $pdo->prepare(
                'INSERT INTO customers (name, whatsapp_number, preference_notes, loyalty_points, last_contacted_at)
                 VALUES (:name, :wa, :notes, :pts, :last)'
            );
            $insO = $pdo->prepare('INSERT INTO customer_occasions (customer_id, label, occasion_date) VALUES (:cid, :lbl, :dt)');
            $seenWa = [];
            foreach (array_reverse($crm['customers']) as $c) {
                $wa = trim((string)($c['wa'] ?? ''));
                if ($wa === '' || isset($seenWa[$wa])) {
                    continue;
                }
                $seenWa[$wa] = true;
                $insC->execute([
                    'name'  => (string)($c['name'] ?? ''),
                    'wa'    => $wa,
                    'notes' => (string)($c['notes'] ?? ''),
                    'pts'   => (int)($c['points'] ?? 0),
                    'last'  => self::toMysqlDate($c['lastContactedAt'] ?? null),
                ]);
                $cid = (int)$pdo->lastInsertId();
                foreach (($c['occasions'] ?? []) as $oc) {
                    $occDate = self::toMysqlDate($oc['date'] ?? null);
                    if (!empty($oc['label']) && $occDate !== null) {
                        $insO->execute(['cid' => $cid, 'lbl' => (string)$oc['label'], 'dt' => $occDate]);
                    }
                }
            }
        }

        if (isset($crm['vouchers']) && is_array($crm['vouchers'])) {
            $pdo->exec('DELETE FROM vouchers');
            $insV = $pdo->prepare(
                'INSERT INTO vouchers (code, title, discount_type, discount_value, min_order_amount, min_item_qty, target_segment, start_at, end_at, is_active)
                 VALUES (:code, :title, :tp, :val, :min_o, :min_q, :seg, :sa, :ea, :act)'
            );
            $seenVouchers = [];
            foreach (array_reverse($crm['vouchers']) as $v) {
                $vCode = strtoupper(trim((string)($v['code'] ?? '')));
                if ($vCode === '' || isset($seenVouchers[$vCode])) {
                    continue;
                }
                $seenVouchers[$vCode] = true;
                $insV->execute([
                    'code'  => $vCode,
                    'title' => (string)($v['title'] ?? ''),
                    'tp'    => ($v['type'] ?? 'PERCENT') === 'FIXED' ? 'FIXED' : 'PERCENT',
                    'val'   => (float)($v['value'] ?? 0),
                    'min_o' => max(0, (float)($v['minOrder'] ?? 0)),
                    'min_q' => max(1, (int)($v['minQty'] ?? 1)),
                    'seg'   => (string)($v['targetSegment'] ?? 'ALL'),
                    'sa'    => self::toMysqlDatetime($v['startAt'] ?? null),
                    'ea'    => self::toMysqlDatetime($v['endAt'] ?? null),
                    'act'   => !isset($v['isActive']) || $v['isActive'] ? 1 : 0,
                ]);
            }
        }
    }
}
