<?php

namespace App\Filament\Resources\MembershipPackageChangeResource\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Resources\MembershipPackageChangeResource;
use App\Services\PackageChangeService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Validation\ValidationException;

class ViewMembershipPackageChange extends ViewRecord
{
    use RefreshesOnRealtimeEvent;

    protected static string $resource = MembershipPackageChangeResource::class;

    protected static ?string $pollingInterval = '5s';

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('verify')
                ->label('Verifikasi')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading(fn (): string => $this->record->isAddRequest()
                    ? 'Verifikasi tambah paket?'
                    : 'Verifikasi ganti paket?')
                ->modalDescription(fn (): string => $this->record->isAddRequest()
                    ? 'Paket baru akan ditambahkan ke keanggotaan member. Booking jadwal lama tetap dipertahankan.'
                    : 'Paket aktif yang dipilih akan diganti. Hanya diproses jika masih di bulan yang sama. Booking jadwal lama tetap dipertahankan.')
                ->visible(fn (): bool => $this->record->isAwaitingReview())
                ->action(function (): void {
                    try {
                        app(PackageChangeService::class)->verify($this->record);
                        $this->record->refresh();
                        Notification::make()
                            ->title($this->record->isAddRequest() ? 'Paket berhasil ditambahkan' : 'Paket berhasil diganti')
                            ->success()
                            ->send();
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->title('Gagal verifikasi')
                            ->body(collect($exception->errors())->flatten()->first())
                            ->danger()
                            ->send();
                    }
                }),
            Actions\Action::make('reject')
                ->label('Tolak')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->isAwaitingReview())
                ->action(function (): void {
                    try {
                        app(PackageChangeService::class)->reject($this->record);
                        $this->record->refresh();
                        Notification::make()->title('Pengajuan ditolak')->success()->send();
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->title('Gagal menolak')
                            ->body(collect($exception->errors())->flatten()->first())
                            ->danger()
                            ->send();
                    }
                }),
            Actions\DeleteAction::make()
                ->label('Hapus')
                ->modalHeading('Hapus pengajuan paket?')
                ->modalDescription('Data pengajuan akan dihapus permanen dari sistem.')
                ->modalSubmitActionLabel('Ya, hapus'),
        ];
    }
}
