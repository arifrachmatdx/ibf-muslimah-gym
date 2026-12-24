<?php

namespace App\Filament\Resources\TrainerResource\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Resources\TrainerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTrainers extends ListRecords
{
    use RefreshesOnRealtimeEvent;

    protected static string $resource = TrainerResource::class;

    protected static ?string $pollingInterval = '5s';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Tambah Personal Trainer'),
        ];
    }
}
