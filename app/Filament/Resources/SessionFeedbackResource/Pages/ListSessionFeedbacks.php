<?php

namespace App\Filament\Resources\SessionFeedbackResource\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Resources\SessionFeedbackResource;
use Filament\Resources\Pages\ListRecords;

class ListSessionFeedbacks extends ListRecords
{
    use RefreshesOnRealtimeEvent;

    protected static string $resource = SessionFeedbackResource::class;

    protected static ?string $pollingInterval = '5s';
}
