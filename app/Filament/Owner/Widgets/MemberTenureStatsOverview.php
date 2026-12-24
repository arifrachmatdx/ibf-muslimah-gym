<?php

namespace App\Filament\Owner\Widgets;

use App\Filament\Widgets\MemberTenureStatsOverview as SharedMemberTenureStatsOverview;

/**
 * Alias widget untuk panel Owner (discoverWidgets di namespace Owner).
 */
class MemberTenureStatsOverview extends SharedMemberTenureStatsOverview
{
    protected static ?int $sort = 2;
}
