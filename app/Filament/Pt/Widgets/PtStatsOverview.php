<?php

namespace App\Filament\Pt\Widgets;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Widgets\Concerns\RendersLbfStatCards;
use App\Services\TrainerFeedbackService;
use Filament\Widgets\Widget;

class PtStatsOverview extends Widget
{
    use RefreshesOnRealtimeEvent;
    use RendersLbfStatCards;

    protected static string $view = 'filament.widgets.lbf-stats-overview';

    protected int|string|array $columnSpan = 'full';

    protected function getHeading(): ?string
    {
        return 'Aktivitas Anda';
    }

    protected function getDescription(): ?string
    {
        return 'Sesi hari ini dan tugas yang menunggu.';
    }

    protected function getCards(): array
    {
        $service = app(TrainerFeedbackService::class);
        $trainer = $service->resolveTrainer();

        if (! $trainer) {
            return [[
                'label' => 'Profil PT',
                'value' => 'Belum terhubung',
                'hint' => 'Hubungi admin',
                'icon' => 'heroicon-o-exclamation-triangle',
                'tone' => 'warning',
            ]];
        }

        $today = $service->todaySessions($trainer)->count();
        $pending = $service->pendingFeedbackBookings($trainer)->count();
        $bookings = $service->bookingsForTrainer($trainer)->count();
        $members = $service->uniqueMembers($trainer)->count();

        return [
            [
                'label' => 'Sesi hari ini',
                'value' => $today,
                'hint' => now()->translatedFormat('d M Y'),
                'icon' => 'heroicon-o-clock',
                'tone' => 'gold',
                'url' => url('/pt/my-schedules'),
            ],
            [
                'label' => 'Feedback pending',
                'value' => $pending,
                'hint' => $pending > 0 ? 'Perlu diisi' : 'Semua selesai',
                'icon' => 'heroicon-o-chat-bubble-left-right',
                'tone' => $pending > 0 ? 'warning' : 'success',
                'url' => url('/pt/feedbacks'),
            ],
            [
                'label' => 'Booking aktif',
                'value' => $bookings,
                'hint' => 'Jadwal mendatang',
                'icon' => 'heroicon-o-ticket',
                'tone' => 'neutral',
            ],
            [
                'label' => 'Member',
                'value' => $members,
                'hint' => 'Yang Anda dampingi',
                'icon' => 'heroicon-o-users',
                'tone' => 'success',
                'url' => url('/pt/my-members'),
            ],
        ];
    }
}
