<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

final class PricingService
{
    public static function calculateDp(
        array $storeSetup,
        array $tiers,
        float $totalAmount,
        string $choice = 'DP',
        int $uniqueSeed = 128
    ): array {
        if ($totalAmount <= 0) {
            return ['pay_now' => 0.0, 'remaining' => 0.0, 'label' => 'Rp 0', 'force_full' => false];
        }

        $requireDp = !empty($storeSetup['require_dp']);
        $minForDp = (float)($storeSetup['min_order_for_dp'] ?? 99999);
        $forceFull = !$requireDp || $totalAmount <= $minForDp;

        if ($forceFull || strtoupper($choice) === 'FULL') {
            return [
                'pay_now'    => $totalAmount,
                'remaining'  => 0.0,
                'label'      => $forceFull ? 'Wajib Lunas 100%' : 'Bayar Lunas 100%',
                'force_full' => $forceFull,
            ];
        }

        $dpType = strtoupper((string)($storeSetup['dp_type'] ?? 'TIERED'));
        $dpValue = (float)($storeSetup['dp_value'] ?? 50);
        $dp = 0.0;
        $label = '';

        if ($dpType === 'TIERED' && !empty($tiers)) {
            $matched = null;
            foreach ($tiers as $t) {
                if ($totalAmount >= (float)$t['min_total'] && $totalAmount <= (float)$t['max_total']) {
                    $matched = $t;
                    break;
                }
            }
            if ($matched !== null) {
                if (strtoupper((string)$matched['mode']) === 'FIXED') {
                    $dp = min($totalAmount, (float)$matched['dp_value']);
                    $label = 'DP Range Rp ' . number_format((float)$matched['dp_value'], 0, ',', '.');
                } else {
                    $pct = (float)$matched['dp_value'];
                    $dp = ceil(($totalAmount * ($pct / 100)) / 500) * 500;
                    $label = 'DP ' . rtrim(rtrim((string)$pct, '0'), '.') . '%';
                }
            } else {
                $dp = ceil(($totalAmount * ($dpValue / 100)) / 500) * 500;
                $label = 'DP ' . rtrim(rtrim((string)$dpValue, '0'), '.') . '%';
            }
        } elseif ($dpType === 'PERCENT') {
            $dp = ceil(($totalAmount * ($dpValue / 100)) / 500) * 500;
            $label = 'DP ' . rtrim(rtrim((string)$dpValue, '0'), '.') . '%';
        } else {
            $dp = min($totalAmount, $dpValue);
            $label = 'DP Tetap Rp ' . number_format($dpValue, 0, ',', '.');
        }

        if (!empty($storeSetup['use_unique_code']) && $dp < $totalAmount) {
            $dp = min($totalAmount, $dp + $uniqueSeed);
            $label .= ' + Kode Unik';
        }

        return [
            'pay_now'    => $dp,
            'remaining'  => max(0.0, $totalAmount - $dp),
            'label'      => $label,
            'force_full' => false,
        ];
    }

    public static function checkDateTimeRange(?string $startAt, ?string $endAt, ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable('now');
        $start = !empty($startAt) ? new DateTimeImmutable($startAt) : null;
        $end = !empty($endAt) ? new DateTimeImmutable($endAt) : null;

        if ($start === null && $end === null) {
            return ['valid' => true, 'status' => 'ALWAYS'];
        }
        if ($start !== null && $now < $start) {
            return ['valid' => false, 'status' => 'UPCOMING'];
        }
        if ($end !== null && $now > $end) {
            return ['valid' => false, 'status' => 'EXPIRED'];
        }
        return ['valid' => true, 'status' => 'ACTIVE'];
    }

    public static function validateVoucherEligibility(
        ?array $voucher,
        float $subtotal,
        int $totalQty = 1,
        ?DateTimeImmutable $now = null
    ): array {
        if (!$voucher || empty($voucher['is_active'])) {
            return ['valid' => false, 'reason' => 'INACTIVE', 'message' => 'Kode voucher tidak ditemukan atau nonaktif.'];
        }

        $range = self::checkDateTimeRange($voucher['start_at'] ?? null, $voucher['end_at'] ?? null, $now);
        if (!$range['valid']) {
            return [
                'valid'   => false,
                'reason'  => $range['status'],
                'message' => $range['status'] === 'UPCOMING'
                    ? 'Voucher ' . $voucher['code'] . ' belum memasuki periode berlaku.'
                    : 'Voucher ' . $voucher['code'] . ' sudah berakhir.',
            ];
        }

        $minOrder = (float)($voucher['min_order_amount'] ?? 0);
        if ($subtotal < $minOrder) {
            return [
                'valid'   => false,
                'reason'  => 'MIN_ORDER',
                'message' => 'Minimal pembelian untuk voucher ' . $voucher['code'] . ' adalah Rp ' . number_format($minOrder, 0, ',', '.'),
            ];
        }

        $minQty = max(1, (int)($voucher['min_item_qty'] ?? 1));
        if ($totalQty < $minQty) {
            return [
                'valid'   => false,
                'reason'  => 'MIN_QTY',
                'message' => 'Minimal pembelian untuk voucher ' . $voucher['code'] . ' adalah ' . $minQty . ' item.',
            ];
        }

        return ['valid' => true, 'reason' => 'OK', 'message' => 'Voucher diterapkan.'];
    }

    public static function calculateVoucherDiscount(?array $voucher, float $subtotal): float
    {
        if (!$voucher || $subtotal <= 0) {
            return 0.0;
        }
        $val = (float)($voucher['discount_value'] ?? 0);
        if (strtoupper((string)($voucher['discount_type'] ?? 'PERCENT')) === 'PERCENT') {
            return round($subtotal * ($val / 100));
        }
        return min($subtotal, $val);
    }
}
