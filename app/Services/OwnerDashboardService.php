<?php

namespace App\Services;

use App\Models\ClassScheduleSession;
use App\Models\MembershipPackageChange;
use App\Models\MembershipRegistration;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;

class OwnerDashboardService
{
    public function stats(?Carbon $from = null, ?Carbon $to = null): array
    {
        $from ??= now()->subDays(30)->startOfDay();
        $to ??= now()->endOfDay();

        return [
            'registrations' => MembershipRegistration::query()
                ->awaitingPaymentReview()
                ->whereBetween('created_at', [$from, $to])
                ->count(),
            'payment_pending' => MembershipRegistration::query()
                ->awaitingPaymentReview()
                ->count(),
            'payment_verified' => MembershipRegistration::query()
                ->where('payment_status', MembershipRegistration::PAYMENT_VERIFIED)
                ->whereBetween('payment_verified_at', [$from, $to])
                ->count(),
            'sessions_week' => ClassScheduleSession::query()
                ->whereBetween('session_date', [now()->startOfWeek(), now()->endOfWeek()])
                ->count(),
            'package_changes' => MembershipPackageChange::query()
                ->whereBetween('created_at', [$from, $to])
                ->count(),
        ];
    }

    public function recentActivities(int $limit = 8)
    {
        return Activity::query()
            ->with('causer')
            ->whereIn('log_name', ['admin', 'owner', 'pt'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function latestRegistrations(int $limit = 5)
    {
        return MembershipRegistration::query()
            ->awaitingPaymentReview()
            ->latest()
            ->limit($limit)
            ->get();
    }
}
