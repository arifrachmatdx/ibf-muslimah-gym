<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Services\MemberWhatsAppService;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class WhatsAppReminders extends Page
{
    use HasPageShield;
    use RefreshesOnRealtimeEvent;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $slug = 'pengingat-whatsapp';

    protected static string $view = 'filament.pages.whatsapp-reminders';

    protected static ?string $navigationLabel = 'Pengingat WhatsApp';

    protected static ?string $title = 'Pengingat WhatsApp';

    protected static ?string $navigationGroup = 'Keanggotaan';

    protected static ?int $navigationSort = 4;

    protected static ?string $pollingInterval = '30s';

    public static function getNavigationBadge(): ?string
    {
        $count = app(MemberWhatsAppService::class)->navigationBadgeCount();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function getSubheading(): ?string
    {
        return 'Kirim pesan WA ke member: pengingat latihan H-1 dan yang belum memilih jadwal.';
    }

    public function getTomorrowBookingsProperty(): Collection
    {
        return app(MemberWhatsAppService::class)->tomorrowTrainingBookings();
    }

    public function getOverdueRegistrationsProperty(): Collection
    {
        return app(MemberWhatsAppService::class)->overdueMonthlyWithoutSchedule();
    }
}
