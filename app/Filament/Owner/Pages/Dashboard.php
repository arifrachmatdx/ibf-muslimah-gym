<?php

namespace App\Filament\Owner\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Owner\Widgets\MemberTenureStatsOverview;
use App\Filament\Owner\Widgets\OwnerStatsOverview;
use App\Services\OwnerDashboardService;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    use RefreshesOnRealtimeEvent;

    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static string $view = 'filament.owner.pages.dashboard';

    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $navigationGroup = 'Ringkasan';

    protected static ?int $navigationSort = 0;

    /**
     * @return array<class-string>
     */
    public function getHeaderWidgets(): array
    {
        return [
            OwnerStatsOverview::class,
            MemberTenureStatsOverview::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    public function getRecentActivitiesProperty()
    {
        return app(OwnerDashboardService::class)->recentActivities();
    }

    public function getLatestRegistrationsProperty()
    {
        return app(OwnerDashboardService::class)->latestRegistrations();
    }
}
