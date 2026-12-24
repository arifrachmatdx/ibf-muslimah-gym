<?php

namespace App\Filament\Pt\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Pt\Widgets\PtStatsOverview;
use App\Services\TrainerFeedbackService;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    use RefreshesOnRealtimeEvent;

    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static string $view = 'filament.pt.pages.dashboard';

    protected static ?string $title = 'Beranda';

    protected static ?string $navigationLabel = 'Beranda';

    protected static ?int $navigationSort = 0;

    /**
     * @return array<class-string>
     */
    public function getHeaderWidgets(): array
    {
        return [
            PtStatsOverview::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    public function getTrainer()
    {
        return app(TrainerFeedbackService::class)->resolveTrainer();
    }

    public function getTodaySessionsProperty()
    {
        $service = app(TrainerFeedbackService::class);
        $trainer = $service->resolveTrainer();

        return $trainer ? $service->todaySessions($trainer) : collect();
    }
}
