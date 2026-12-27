<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\AppUrl;
use App\Core\Controller;
use App\Core\Request;
use App\Models\OrderModel;
use App\Models\StoreSetupModel;
use App\Models\VoucherModel;
use App\Services\AppStateService;
use App\Services\PricingService;
use App\Services\SchemaMigrator;

final class OrderApiController extends Controller
{
    public function index(Request $request): void
    {
        $status = (string)$request->query('status', 'ALL');
        $search = (string)$request->query('q', '');
        $page = (int)$request->query('page', 1);
        $perPage = (int)$request->query('per_page', 10);

        $result = (new OrderModel())->paginateOrders($status, $search, $page, $perPage);
        $this->json(['ok' => true, 'data' => $result]);
    }

    public function store(Request $request): void
    {
        $name = mb_substr(trim((string)$request->input('customer_name', '')), 0, 120);
        $wa = mb_substr(preg_replace('/[^0-9+]/', '', (string)$request->input('customer_wa', '')) ?? '', 0, 25);
        $cart = $request->input('items', []);

        if ($name === '' || $wa === '' || !is_array($cart) || empty($cart) || count($cart) > 30) {
            $this->json(['ok' => false, 'message' => 'Data pemesan atau item keranjang tidak valid (maks 30 item).'], 422);
            return;
        }

        $subtotal = 0.0;
        $totalQty = 0;
        foreach ($cart as $it) {
            if (!is_array($it)) {
                $this->json(['ok' => false, 'message' => 'Format item pesanan tidak valid.'], 422);
                return;
            }
            $qty = (int)($it['qty'] ?? 1);
            $unitPrice = (float)($it['unit_price'] ?? 0);
            if ($qty < 1 || $qty > 500 || $unitPrice < 0) {
                $this->json(['ok' => false, 'message' => 'Jumlah atau harga item tidak valid.'], 422);
                return;
            }
            if (!empty($it['components']) && (!is_array($it['components']) || count($it['components']) > 100)) {
                $this->json(['ok' => false, 'message' => 'Komponen custom melebihi batas.'], 422);
                return;
            }
            $subtotal += $unitPrice * $qty;
            $totalQty += $qty;
        }

        $voucherCode = trim((string)$request->input('voucher_code', ''));
        $discount = 0.0;
        if ($voucherCode !== '') {
            $voucher = (new VoucherModel())->findByCode($voucherCode);
            $check = PricingService::validateVoucherEligibility($voucher, $subtotal, $totalQty);
            if (!$check['valid']) {
                $this->json(['ok' => false, 'message' => $check['message']], 422);
                return;
            }
            $discount = PricingService::calculateVoucherDiscount($voucher, $subtotal);
        }

        $grandTotal = max(0.0, $subtotal - $discount);
        $setupModel = new StoreSetupModel();
        $dpCalc = PricingService::calculateDp(
            $setupModel->getSetup(),
            $setupModel->getDpTiers(),
            $grandTotal,
            (string)$request->input('payment_choice', 'DP')
        );

        $rawSchedule = str_replace('T', ' ', trim((string)$request->input('schedule_at', '')));
        if ($rawSchedule === '') {
            $rawSchedule = date('Y-m-d H:i:s');
        } elseif (strlen($rawSchedule) === 16) {
            $rawSchedule .= ':00';
        }

        $orderCode = 'BQ-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $proofPath = mb_substr(trim((string)$request->input('proof_label', '')), 0, 180);
        $proofData = (string)$request->input('proof_image_data', '');
        if ($proofData !== '') {
            $savedProof = $this->saveProofImage($orderCode, $proofData);
            if ($savedProof === null) {
                $this->json(['ok' => false, 'message' => 'File bukti pembayaran tidak valid atau melebihi batas ukuran (maks 800 KB).'], 422);
                return;
            }
            $proofPath = $savedProof;
        }

        SchemaMigrator::ensureUpToDate(\App\Core\Database::pdo());
        $result = (new OrderModel())->createOrderWithInventory([
            'order_code'       => $orderCode,
            'customer_name'    => $name,
            'customer_wa'      => $wa,
            'fulfillment_type' => (string)$request->input('fulfillment_type', 'Ambil di Toko'),
            'delivery_address' => (string)$request->input('delivery_address', ''),
            'schedule_at'      => $rawSchedule,
            'voucher_code'     => $voucherCode ?: null,
            'subtotal_amount'  => $subtotal,
            'discount_amount'  => $discount,
            'total_amount'     => $grandTotal,
            'dp_paid'          => $dpCalc['pay_now'],
            'remaining_amount' => $dpCalc['remaining'],
            'dp_status'        => $dpCalc['remaining'] <= 0 ? 'Menunggu Verifikasi Lunas' : 'Menunggu Verifikasi DP',
            'proof_file_path'  => $proofPath,
        ], $cart);

        if (!$result['ok']) {
            $this->json([
                'ok'        => false,
                'message'   => 'Stok barang/bahan tidak mencukupi.',
                'shortages' => $result['shortages'],
            ], 409);
            return;
        }

        // Sync customer (normalized WA matching), loyalty points (within configured range), and optional occasion
        $setup = $setupModel->getSetup();
        $ptsPer = max(1000.0, (float)($setup['loyalty_points_per_amount'] ?? 10000));
        $loyaltyRange = PricingService::checkDateTimeRange($setup['loyalty_start_at'] ?? null, $setup['loyalty_end_at'] ?? null);
        $earnedPts = $loyaltyRange['valid'] ? (int)floor($grandTotal / $ptsPer) : 0;

        $custId = (new \App\Models\CustomerModel())->syncFromOrder(
            $name,
            $wa,
            $earnedPts,
            (string)$request->input('occasion_label', ''),
            (string)$request->input('occasion_date', '')
        );

        $linkOrder = \App\Core\Database::pdo()->prepare('UPDATE orders SET customer_id = :cid WHERE id = :oid');
        $linkOrder->execute(['cid' => $custId, 'oid' => (int)$result['order_id']]);

        \App\Core\Auth::startSession();
        $_SESSION['cart'] = [];

        $proofUrl = null;
        if ($proofPath !== '' && str_starts_with($proofPath, 'uploads/')) {
            $baseUrl = AppUrl::baseUrl();
            $proofUrl = ($baseUrl !== '' ? $baseUrl : '') . '/' . ltrim($proofPath, '/');
        }

        $this->json([
            'ok'            => true,
            'order_code'    => $orderCode,
            'dp'            => $dpCalc,
            'deducted'      => $result['deducted'],
            'earned_points' => $earnedPts,
            'proof_url'     => $proofUrl,
        ], 201);
    }

    public function verifyDp(Request $request): void
    {
        $code = mb_substr(trim((string)$request->param('code', '')), 0, 50);
        if ($code === '') {
            $this->json(['ok' => false, 'message' => 'Kode order wajib diisi.'], 422);
            return;
        }
        $affected = (new OrderModel())->updateStatus($code, 'DP Terverifikasi');
        if ($affected === 0) {
            $this->json(['ok' => false, 'message' => 'Order tidak ditemukan.'], 404);
            return;
        }
        $this->json(['ok' => true, 'order_code' => $code, 'status' => 'DP Terverifikasi']);
    }

    public function cancel(Request $request): void
    {
        $code = mb_substr(trim((string)$request->param('code', '')), 0, 50);
        if ($code === '') {
            $this->json(['ok' => false, 'message' => 'Kode order wajib diisi.'], 422);
            return;
        }

        $result = (new OrderModel())->cancelOrderWithInventory($code);
        if (!$result['ok']) {
            $this->json(
                ['ok' => false, 'message' => $result['message'] ?? 'Gagal membatalkan pesanan.'],
                (int)($result['status_code'] ?? 400)
            );
            return;
        }

        $this->json([
            'ok'         => true,
            'order_code' => $code,
            'status'     => 'Dibatalkan',
            'restored'   => $result['restored'],
            'state'      => AppStateService::getAdminState(),
        ]);
    }

    /**
     * Validate and persist a base64 payment proof image under public/uploads/proofs/.
     */
    private function saveProofImage(string $orderCode, string $dataUrl): ?string
    {
        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/is', $dataUrl, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '' || strlen($binary) > 819200) {
            return null;
        }

        $imgInfo = @getimagesizefromstring($binary);
        if ($imgInfo === false) {
            return null;
        }

        $extMap = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_WEBP => 'webp',
        ];
        $ext = $extMap[$imgInfo[2] ?? 0] ?? null;
        if ($ext === null) {
            return null;
        }

        $uploadDir = dirname(__DIR__, 3) . '/public/uploads/proofs';
        if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            return null;
        }

        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '', $orderCode) ?: ('ORD-' . time());
        $fileName = $safeCode . '.' . $ext;
        if (@file_put_contents($uploadDir . '/' . $fileName, $binary) === false) {
            return null;
        }

        return 'uploads/proofs/' . $fileName;
    }
}
