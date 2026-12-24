<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Widgets\Concerns\RendersLbfStatCards;
use App\Services\MemberTenureService;
use Filament\Widgets\Widget;

class MemberTenureStatsOverview extends Widget
{
    use RefreshesOnRealtimeEvent;
    use RendersLbfStatCards;

    protected static string $view = 'filament.widgets.lbf-stats-overview';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    protected function getStatsPollingInterval(): ?string
    {
        return '30s';
    }

    protected function getHeading(): ?string
    {
        return 'Ringkasan Member';
    }

    protected function getDescription(): ?string
    {
        $months = MemberTenureService::NEW_MEMBER_MONTHS;

        return "Total member terverifikasi. Baru = kurang dari {$months} bulan, lama = {$months} bulan ke atas (dari tanggal verifikasi).";
    }

    protected function getCards(): array
    {
        $stats = app(MemberTenureService::class)->summary();
        $months = $stats['months'];
        $cutoffLabel = $stats['cutoff']->translatedFormat('d M Y');

        return [
            [
                'label' => 'Total member',
                'value' => $stats['total'],
                'hint' => 'Keanggotaan terverifikasi',
                'icon' => 'heroicon-o-user-group',
                'tone' => 'gold',
            ],
            [
                'label' => 'Member baru',
                'value' => $stats['new'],
                'hint' => "Bergabung setelah {$cutoffLabel} (< {$months} bulan)",
                'icon' => 'heroicon-o-sparkles',
                'tone' => 'success',
            ],
            [
                'label' => 'Member lama',
                'value' => $stats['old'],
                'hint' => "Bergabung sebelum {$cutoffLabel} (≥ {$months} bulan)",
                'icon' => 'heroicon-o-identification',
                'tone' => 'neutral',
            ],
        ];
    }
}
