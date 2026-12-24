<?php

namespace App\Filament\Member\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Member\Widgets\MemberStatsOverview;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    use RefreshesOnRealtimeEvent;

    protected static ?string $navigationIcon = 'heroicon-o-user-circle';

    protected static string $view = 'filament.member.pages.dashboard';

    protected static ?string $title = 'Beranda';

    protected static ?string $navigationLabel = 'Beranda';

    protected static ?int $navigationSort = 1;

    protected static ?string $pollingInterval = '20s';

    public function getSubheading(): ?string
    {
        return 'Ringkasan keanggotaan Anda di IBF Muslimah';
    }

    /**
     * @return array<class-string>
     */
    public function getHeaderWidgets(): array
    {
        return [
            MemberStatsOverview::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    public function getRegistration()
    {
        return auth()->user()?->membershipRegistration;
    }

    public function getRecentFeedbacksProperty()
    {
        return \App\Models\SessionFeedback::query()
            ->where('user_id', auth()->id())
            ->with(['trainer', 'session'])
            ->latest('submitted_at')
            ->limit(5)
            ->get();
    }
}
