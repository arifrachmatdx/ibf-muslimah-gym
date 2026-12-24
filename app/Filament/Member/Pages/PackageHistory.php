<?php

namespace App\Filament\Member\Pages;

use App\Models\MembershipPackageChange;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class PackageHistory extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static string $view = 'filament.member.pages.package-history';

    protected static ?string $navigationLabel = 'Riwayat Paket';

    protected static ?string $title = 'Riwayat Paket';

    protected static ?string $navigationGroup = 'Keanggotaan Saya';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) auth()->user()?->hasVerifiedMembership();
    }

    public static function canAccess(): bool
    {
        return static::shouldRegisterNavigation();
    }

    public function getSubheading(): ?string
    {
        return 'Riwayat pengajuan tambah paket dan ganti paket Anda.';
    }

    public function getRegistration()
    {
        return auth()->user()?->membershipRegistration;
    }

    /**
     * @return Collection<int, MembershipPackageChange>
     */
    public function getHistoryProperty(): Collection
    {
        $user = auth()->user();

        if (! $user) {
            return collect();
        }

        return $user->packageChanges()
            ->latest('payment_submitted_at')
            ->latest('id')
            ->get();
    }

    /**
     * @return array{total: int, pending: int, approved: int, rejected: int, add: int, change: int}
     */
    public function getHistoryStatsProperty(): array
    {
        $history = $this->history;

        return [
            'total' => $history->count(),
            'pending' => $history->where('status', MembershipPackageChange::STATUS_PENDING)->count(),
            'approved' => $history->where('status', MembershipPackageChange::STATUS_APPROVED)->count(),
            'rejected' => $history->where('status', MembershipPackageChange::STATUS_REJECTED)->count(),
            'add' => $history->where('request_type', MembershipPackageChange::REQUEST_ADD)->count(),
            'change' => $history->where('request_type', MembershipPackageChange::REQUEST_CHANGE)->count(),
        ];
    }
}
