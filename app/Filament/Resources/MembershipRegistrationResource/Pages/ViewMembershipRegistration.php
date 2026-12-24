<?php

namespace App\Filament\Resources\MembershipRegistrationResource\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Filament\Resources\MembershipRegistrationResource;
use App\Models\MembershipRegistration;
use App\Services\MemberAccountService;
use App\Services\MemberWhatsAppService;
use Filament\Actions;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewMembershipRegistration extends ViewRecord
{
    use RefreshesOnRealtimeEvent;

    protected static string $resource = MembershipRegistrationResource::class;

    protected static ?string $pollingInterval = '5s';

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('verify_payment')
                ->label('Verifikasi Pembayaran')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Verifikasi pembayaran?')
                ->modalDescription('Status pembayaran akan menjadi lunas. Setelah itu Anda bisa kirim WhatsApp ke member.')
                ->visible(fn (): bool => in_array($this->record->payment_status, [
                    MembershipRegistration::PAYMENT_SUBMITTED,
                    MembershipRegistration::PAYMENT_PENDING,
                ], true))
                ->action(function (): void {
                    app(MemberAccountService::class)->verifyPayment($this->record);
                    $this->record->refresh();

                    $url = app(MemberWhatsAppService::class)->paymentVerifiedUrl($this->record);

                    $notification = Notification::make()
                        ->title('Pembayaran diverifikasi')
                        ->success()
                        ->persistent();

                    if ($url) {
                        $notification
                            ->body('Kirim WhatsApp untuk mengarahkan member memilih jadwal.')
                            ->actions([
                                NotificationAction::make('kirim_wa')
                                    ->label('Kirim WA ke Member')
                                    ->url($url)
                                    ->openUrlInNewTab()
                                    ->button(),
                            ]);
                    } else {
                        $notification->body('Keanggotaan aktif, tetapi nomor WhatsApp member belum tersedia.');
                    }

                    $notification->send();
                }),
            Actions\Action::make('wa_payment_verified')
                ->label('Kirim WA Lunas')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->color('success')
                ->url(fn (): ?string => app(MemberWhatsAppService::class)->paymentVerifiedUrl($this->record))
                ->openUrlInNewTab()
                ->visible(fn (): bool => $this->record->payment_status === MembershipRegistration::PAYMENT_VERIFIED
                    && app(MemberWhatsAppService::class)->hasPhone($this->record)),
            Actions\EditAction::make(),
            Actions\DeleteAction::make()
                ->label('Hapus'),
        ];
    }
}
