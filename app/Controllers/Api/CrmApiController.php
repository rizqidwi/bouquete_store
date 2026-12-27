<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Models\CustomerModel;
use App\Models\VoucherModel;
use App\Services\PricingService;

final class CrmApiController extends Controller
{
    public function customers(Request $request): void
    {
        $q = $request->query('q');
        $page = (int)$request->query('page', 1);
        $perPage = (int)$request->query('per_page', 10);

        $this->json([
            'ok'   => true,
            'data' => (new CustomerModel())->paginateAll($q ? (string)$q : null, $page, $perPage),
        ]);
    }

    public function vouchers(Request $request): void
    {
        $page = (int)$request->query('page', 1);
        $perPage = (int)$request->query('per_page', 10);
        $this->json(['ok' => true, 'data' => (new VoucherModel())->paginateAll($page, $perPage)]);
    }

    public function storeVoucher(Request $request): void
    {
        $code = trim((string)$request->input('code', ''));
        $val = (float)$request->input('discount_value', 0);
        $startAt = $request->input('start_at');
        $endAt = $request->input('end_at');

        if ($code === '' || $val <= 0) {
            $this->json(['ok' => false, 'message' => 'Kode voucher dan nilai diskon wajib diisi.'], 422);
            return;
        }
        if (!empty($startAt) && !empty($endAt) && strtotime((string)$startAt) > strtotime((string)$endAt)) {
            $this->json(['ok' => false, 'message' => 'Waktu berakhir voucher harus setelah waktu mulai.'], 422);
            return;
        }

        $id = (new VoucherModel())->create($request->all());
        $this->json(['ok' => true, 'id' => $id], 201);
    }

    public function validateVoucher(Request $request): void
    {
        $code = (string)$request->input('code', '');
        $subtotal = (float)$request->input('subtotal', 0);
        $totalQty = max(1, (int)$request->input('total_qty', 1));

        $voucher = (new VoucherModel())->findByCode($code);
        $check = PricingService::validateVoucherEligibility($voucher, $subtotal, $totalQty);
        $discount = $check['valid'] ? PricingService::calculateVoucherDiscount($voucher, $subtotal) : 0.0;

        $this->json([
            'ok'       => $check['valid'],
            'reason'   => $check['reason'],
            'message'  => $check['message'],
            'discount' => $discount,
            'voucher'  => $check['valid'] ? $voucher : null,
        ], $check['valid'] ? 200 : 422);
    }
}
