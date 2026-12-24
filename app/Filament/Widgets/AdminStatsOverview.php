<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Widgets\Concerns\RendersLbfStatCards;
use App\Models\ClassSchedule;
use App\Models\MemberScheduleBooking;
use App\Models\MembershipPackageChange;
use App\Models\MembershipRegistration;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\Widget;

class AdminStatsOverview extends Widget
{
    use HasWidgetShield;
    use RefreshesOnRealtimeEvent;
    use RendersLbfStatCards;

    protected static string $view = 'filament.widgets.lbf-stats-overview';

    protected int|string|array $columnSpan = 'full';

    protected function getStatsPollingInterval(): ?string
    {
        return '15s';
    }

    protected function getHeading(): ?string
    {
        return 'Ringkasan hari ini';
    }

    protected function getDescription(): ?string
    {
        return 'Hal yang perlu perhatian dan status operasional.';
    }

    protected function getCards(): array
    {
        $pendingPayments = MembershipRegistration::query()
            ->where('payment_status', MembershipRegistration::PAYMENT_SUBMITTED)
            ->count();

        $pendingPackages = MembershipPackageChange::query()
            ->where('status', MembershipPackageChange::STATUS_PENDING)
            ->count();

        $pendingExcuses = MemberScheduleBooking::query()
            ->where('status', MemberScheduleBooking::STATUS_EXCUSED)
            ->where('excuse_status', MemberScheduleBooking::EXCUSE_PENDING)
            ->count();

        $activeSchedules = ClassSchedule::query()
            ->whereDate('week_end_date', '>=', now()->toDateString())
            ->count();

        return [
            [
                'label' => 'Verifikasi pembayaran',
                'value' => $pendingPayments,
                'hint' => $pendingPayments > 0 ? 'Perlu dicek sekarang' : 'Tidak ada antrean',
                'icon' => 'heroicon-o-banknotes',
                'tone' => $pendingPayments > 0 ? 'warning' : 'success',
                'url' => url('/admin/membership-registrations'),
            ],
            [
                'label' => 'Pengajuan paket',
                'value' => $pendingPackages,
                'hint' => $pendingPackages > 0 ? 'Menunggu proses' : 'Semua beres',
                'icon' => 'heroicon-o-arrow-path-rounded-square',
                'tone' => $pendingPackages > 0 ? 'warning' : 'neutral',
                'url' => url('/admin/membership-package-changes'),
            ],
            [
                'label' => 'Izin pending',
                'value' => $pendingExcuses,
                'hint' => $pendingExcuses > 0 ? 'Butuh konfirmasi' : 'Tidak ada izin baru',
                'icon' => 'heroicon-o-document-text',
                'tone' => $pendingExcuses > 0 ? 'warning' : 'neutral',
                'url' => url('/admin/member-schedule-bookings'),
            ],
            [
                'label' => 'Jadwal aktif',
                'value' => $activeSchedules,
                'hint' => 'Periode jadwal yang masih berjalan',
                'icon' => 'heroicon-o-calendar-days',
                'tone' => 'gold',
                'url' => url('/admin/class-schedules'),
            ],
        ];
    }
}
