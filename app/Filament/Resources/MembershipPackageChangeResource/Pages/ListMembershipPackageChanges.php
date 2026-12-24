<?php

namespace App\Filament\Resources\MembershipPackageChangeResource\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Resources\MembershipPackageChangeResource;
use Filament\Resources\Pages\ListRecords;

class ListMembershipPackageChanges extends ListRecords
{
    use RefreshesOnRealtimeEvent;

    protected static string $resource = MembershipPackageChangeResource::class;

    protected static ?string $pollingInterval = '5s';
}
