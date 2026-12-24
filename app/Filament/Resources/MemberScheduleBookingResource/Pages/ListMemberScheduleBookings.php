<?php

namespace App\Filament\Resources\MemberScheduleBookingResource\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Resources\MemberScheduleBookingResource;
use Filament\Resources\Pages\ListRecords;

class ListMemberScheduleBookings extends ListRecords
{
    use RefreshesOnRealtimeEvent;

    protected static string $resource = MemberScheduleBookingResource::class;

    protected static ?string $pollingInterval = '5s';
}
