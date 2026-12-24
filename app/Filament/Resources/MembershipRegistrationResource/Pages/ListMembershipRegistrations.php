<?php

namespace App\Filament\Resources\MembershipRegistrationResource\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Resources\MembershipRegistrationResource;
use App\Models\MembershipRegistration;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListMembershipRegistrations extends ListRecords
{
    use RefreshesOnRealtimeEvent;

    protected static string $resource = MembershipRegistrationResource::class;

    protected static ?string $pollingInterval = '5s';

    public function getTitle(): string
    {
        return match ($this->activeTab) {
            'gym' => 'Pendaftaran Gym',
            'workout' => 'Pendaftaran Workout',
            default => 'Pendaftaran Member',
        };
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua')
                ->badge(MembershipRegistration::query()->count()),
            'gym' => Tab::make('Gym')
                ->icon('heroicon-o-building-library')
                ->badge(MembershipRegistration::query()->where('type', 'gym')->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'gym')),
            'workout' => Tab::make('Workout')
                ->icon('heroicon-o-bolt')
                ->badge(MembershipRegistration::query()->where('type', 'workout')->count())
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'workout')),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'gym';
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
