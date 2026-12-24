<?php

namespace App\Filament\Owner\Widgets;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Widgets\Concerns\RendersLbfStatCards;
use App\Services\OwnerDashboardService;
use Filament\Widgets\Widget;

class OwnerStatsOverview extends Widget
{
    use RefreshesOnRealtimeEvent;
    use RendersLbfStatCards;

    protected static string $view = 'filament.widgets.lbf-stats-overview';

    protected int|string|array $columnSpan = 'full';

    protected function getStatsPollingInterval(): ?string
    {
        return '30s';
    }

    protected function getHeading(): ?string
    {
        return 'Ringkasan operasional';
    }

    protected function getDescription(): ?string
    {
        return '30 hari terakhir & antrean yang masih terbuka.';
    }

    protected function getCards(): array
    {
        $stats = app(OwnerDashboardService::class)->stats(
            now()->subDays(30)->startOfDay(),
            now()->endOfDay()
        );

        return [
            [
                'label' => 'Calon member baru',
                'value' => $stats['registrations'],
                'hint' => 'Menunggu verifikasi · 30 hari',
                'icon' => 'heroicon-o-user-plus',
                'tone' => 'gold',
                'url' => url('/owner/laporan-reservasi'),
            ],
            [
                'label' => 'Pembayaran pending',
                'value' => $stats['payment_pending'],
                'hint' => $stats['payment_pending'] > 0 ? 'Menunggu verifikasi admin' : 'Tidak ada antrean',
                'icon' => 'heroicon-o-banknotes',
                'tone' => $stats['payment_pending'] > 0 ? 'warning' : 'success',
            ],
            [
                'label' => 'Pembayaran terverifikasi',
                'value' => $stats['payment_verified'],
                'hint' => '30 hari terakhir',
                'icon' => 'heroicon-o-check-circle',
                'tone' => 'success',
            ],
            [
                'label' => 'Sesi minggu ini',
                'value' => $stats['sessions_week'],
                'hint' => 'Jadwal kelas aktif',
                'icon' => 'heroicon-o-calendar-days',
                'tone' => 'neutral',
                'url' => url('/owner/laporan-jadwal'),
            ],
        ];
    }
}
