<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    use RefreshesOnRealtimeEvent;

    protected static string $resource = UserResource::class;

    protected static ?string $pollingInterval = '5s';

    public function getTitle(): string
    {
        return match ($this->activeTab) {
            'member' => 'Pengguna Member',
            'trainer' => 'Pengguna PT',
            'admin' => 'Pengguna Admin',
            default => 'Semua Pengguna',
        };
    }

    public function getTabs(): array
    {
        return [
            'member' => Tab::make('Member')
                ->icon('heroicon-o-user-circle')
                ->badge($this->roleCount('member'))
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->role('member')),
            'trainer' => Tab::make('PT')
                ->icon('heroicon-o-academic-cap')
                ->badge($this->roleCount('trainer'))
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->role('trainer')),
            'admin' => Tab::make('Admin')
                ->icon('heroicon-o-shield-check')
                ->badge($this->adminCount())
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->role(['super_admin', 'panel_user'])),
            'semua' => Tab::make('Semua')
                ->icon('heroicon-o-users')
                ->badge(User::query()->count()),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'member';
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    private function roleCount(string $role): int
    {
        return User::query()->role($role)->count();
    }

    private function adminCount(): int
    {
        return User::query()->role(['super_admin', 'panel_user'])->count();
    }
}
