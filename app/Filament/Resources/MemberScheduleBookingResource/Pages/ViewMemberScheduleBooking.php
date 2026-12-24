<?php

namespace App\Filament\Resources\MemberScheduleBookingResource\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Resources\MemberScheduleBookingResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewMemberScheduleBooking extends ViewRecord
{
    use RefreshesOnRealtimeEvent;

    protected static string $resource = MemberScheduleBookingResource::class;

    protected static ?string $pollingInterval = '5s';

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label('Hapus')
                ->modalHeading('Hapus booking?')
                ->modalDescription('Data booking akan dihapus permanen dari sistem.')
                ->modalSubmitActionLabel('Ya, hapus'),
        ];
    }
}
