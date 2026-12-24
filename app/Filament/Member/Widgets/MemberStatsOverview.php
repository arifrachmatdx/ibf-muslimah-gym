<?php

namespace App\Filament\Member\Widgets;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Widgets\Concerns\RendersLbfStatCards;
use App\Models\MemberPackage;
use App\Models\MemberScheduleBooking;
use App\Services\PackageChangeService;
use App\Services\ScheduleBookingService;
use App\Support\MembershipPackage;
use Filament\Widgets\Widget;

class MemberStatsOverview extends Widget
{
    use RefreshesOnRealtimeEvent;
    use RendersLbfStatCards;

    protected static string $view = 'filament.widgets.lbf-stats-overview';

    protected int|string|array $columnSpan = 'full';

    protected function getHeading(): ?string
    {
        return 'Ringkasan Anda';
    }

    protected function getDescription(): ?string
    {
        return 'Status paket, jadwal, dan jatah latihan.';
    }

    protected function getCards(): array
    {
        $user = auth()->user();
        $registration = $user?->membershipRegistration;

        if (! $user || ! $registration) {
            return [[
                'label' => 'Status',
                'value' => 'Belum terhubung',
                'hint' => 'Hubungi admin IBF',
                'icon' => 'heroicon-o-exclamation-triangle',
                'tone' => 'warning',
            ]];
        }

        app(PackageChangeService::class)->ensureInitialPackage($registration);
        $packages = app(PackageChangeService::class)->activePackagesFor($user);
        $booking = app(ScheduleBookingService::class);

        $upcoming = MemberScheduleBooking::query()
            ->where('user_id', $user->id)
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->where(function ($q): void {
                $q->whereHas('session', fn ($s) => $s->whereDate('session_date', '>=', now()->toDateString()))
                    ->orWhere(function ($open): void {
                        $open->where('booking_kind', MemberScheduleBooking::KIND_OPEN_GYM)
                            ->whereDate('open_date', '>=', now()->toDateString());
                    });
            })
            ->count();

        $ptPackage = $packages->first(
            fn (MemberPackage $pkg) => MembershipPackage::hasPtMeetingQuota($pkg->package_slug)
        );

        $ptRemaining = $ptPackage
            ? $booking->remainingPtMeetings($user, $ptPackage)
            : null;

        $packageNames = $packages->isNotEmpty()
            ? $packages->pluck('package_name')->implode(' · ')
            : ($registration->package_name ?: '—');

        return [
            [
                'label' => 'Paket aktif',
                'value' => $packageNames,
                'hint' => $registration->payment_status_label,
                'icon' => 'heroicon-o-check-badge',
                'tone' => $registration->payment_status === 'verified' ? 'success' : 'warning',
                'url' => url('/member/change-package'),
            ],
            [
                'label' => 'Jadwal saya',
                'value' => $upcoming,
                'hint' => 'Booking aktif ke depan',
                'icon' => 'heroicon-o-calendar-days',
                'tone' => 'gold',
                'url' => url('/member/browse-schedules'),
            ],
            [
                'label' => 'Sisa jatah PT',
                'value' => $ptRemaining === null ? '—' : (string) $ptRemaining,
                'hint' => $ptRemaining === null ? 'Tanpa kuota PT bulanan' : 'Bulan ini',
                'icon' => 'heroicon-o-user',
                'tone' => $ptRemaining === null ? 'neutral' : ($ptRemaining > 0 ? 'success' : 'danger'),
            ],
            [
                'label' => 'Status member',
                'value' => $registration->status_label,
                'hint' => $registration->type_label,
                'icon' => 'heroicon-o-identification',
                'tone' => $registration->status === 'approved' ? 'success' : 'warning',
            ],
        ];
    }
}
