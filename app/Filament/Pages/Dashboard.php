<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Widgets\AdminStatsOverview;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    use RefreshesOnRealtimeEvent;

    /**
     * @var view-string
     */
    protected static string $view = 'filament.pages.admin-dashboard';

    public function getWidgets(): array
    {
        return [
            AdminStatsOverview::class,
            \App\Filament\Widgets\MemberTenureStatsOverview::class,
        ];
    }

    public function getColumns(): int|string|array
    {
        return 1;
    }
}
