<?php

namespace App\Services;

use App\Models\MembershipRegistration;
use Illuminate\Support\Carbon;

class MemberTenureService
{
    public const NEW_MEMBER_MONTHS = 3;

    /**
     * Member terverifikasi: baru (< 3 bulan) vs lama (≥ 3 bulan),
     * dihitung dari tanggal verifikasi pembayaran (fallback created_at).
     *
     * @return array{total: int, new: int, old: int, cutoff: Carbon, months: int}
     */
    public function summary(?Carbon $at = null): array
    {
        $at ??= now();
        $months = self::NEW_MEMBER_MONTHS;
        $cutoff = $at->copy()->subMonths($months)->startOfDay();

        $base = MembershipRegistration::query()
            ->where('payment_status', MembershipRegistration::PAYMENT_VERIFIED)
            ->where('status', MembershipRegistration::STATUS_APPROVED);

        $total = (clone $base)->count();

        $new = (clone $base)
            ->whereRaw('COALESCE(payment_verified_at, created_at) >= ?', [$cutoff])
            ->count();

        $old = max(0, $total - $new);

        return [
            'total' => $total,
            'new' => $new,
            'old' => $old,
            'cutoff' => $cutoff,
            'months' => $months,
        ];
    }
}
